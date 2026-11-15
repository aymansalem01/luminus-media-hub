<?php

namespace App\Support;

use App\Models\Lms\Course;
use App\Models\Lms\Lesson;
use App\Models\Lms\Topic;
use DOMDocument;
use DOMElement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Course content as a Brightspace-style package: a zip with imsmanifest.xml
 * (lessons as modules, their items inside) and the actual files.
 *
 * Export also writes luminus-content.json so that our own packages come back
 * exactly as they left. A package made by Brightspace has no such file and is
 * read from its manifest instead.
 */
class CoursePackage
{
    public const MANIFEST = 'imsmanifest.xml';

    public const EXACT = 'luminus-content.json';

    /** Files a package may bring in, the same set an instructor may upload. */
    private const EXTENSIONS = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'zip', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'mp3', 'wav', 'm4a', 'mp4', 'mov', 'webm'];

    private const MAX_ENTRIES = 5000;

    private const MAX_UNPACKED_BYTES = 3 * 1024 * 1024 * 1024;

    private const MAX_LESSONS = 300;

    private const MAX_TOPICS = 3000;

    // ── Export ───────────────────────────────────────────────────────────

    /**
     * Build the zip in a temporary file and return its path.
     */
    public function export(Course $course): string
    {
        $course->load('lessons.topics');
        $disk = Storage::disk('local');

        $path = tempnam(sys_get_temp_dir(), 'lms-export-');
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('The package could not be created.');
        }

        $exact = ['version' => 1, 'course' => ['code' => $course->code, 'title' => $course->translated('title')], 'lessons' => []];
        $items = '';
        $resources = '';
        $xml = fn (?string $text) => htmlspecialchars((string) $text, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        foreach ($course->lessons->values() as $lessonIndex => $lesson) {
            $lessonId = sprintf('lesson_%03d', $lessonIndex + 1);
            $lessonData = ['title' => $lesson->translated('title'), 'topics' => []];
            $topicItems = '';

            foreach ($lesson->topics->values() as $topicIndex => $topic) {
                $topicId = sprintf('%s_topic_%03d', $lessonId, $topicIndex + 1);
                $title = (string) $topic->translated('title');
                $body = $topic->translated('body');
                $entry = null;
                $href = '';
                $material = 'contentfile';

                if ($topic->file_path && $disk->exists($topic->file_path)) {
                    $entry = $lessonId.'/'.sprintf('%03d_', $topicIndex + 1).$this->safeName($topic->file_name ?: basename($topic->file_path));
                    $zip->addFile($disk->path($topic->file_path), $entry);
                    $href = $entry;
                } elseif ($topic->type === 'page') {
                    $entry = $lessonId.'/'.sprintf('%03d_', $topicIndex + 1).(Str::slug($title) ?: 'page').'.html';
                    $zip->addFromString($entry, "<!doctype html>\n<html><head><meta charset=\"utf-8\"><title>".$xml($title)."</title></head>\n<body dir=\"auto\">\n".$topic->bodyHtml()."\n</body></html>\n");
                    $href = $entry;
                } elseif ($topic->video_url) {
                    $href = $topic->video_url;
                    $material = 'contentlink';
                }

                $topicItems .= "\n        <item identifier=\"{$topicId}\" identifierref=\"{$topicId}_res\">\n          <title>".$xml($title)."</title>\n        </item>";
                $resources .= "\n    <resource identifier=\"{$topicId}_res\" type=\"webcontent\" d2l_2p0:material_type=\"{$material}\" href=\"".$xml($href).'" title="'.$xml($title).'">'
                    .($entry ? "\n      <file href=\"".$xml($entry)."\"/>\n    " : '').'</resource>';

                $lessonData['topics'][] = [
                    'type' => $topic->type, 'title' => $title, 'body' => $body, 'url' => $topic->video_url,
                    'file' => $topic->file_path && $entry ? $entry : null, 'file_name' => $topic->file_name,
                ];
            }

            $items .= "\n      <item identifier=\"{$lessonId}\" d2l_2p0:material_type=\"contentmodule\">\n        <title>".$xml($lessonData['title'])."</title>{$topicItems}\n      </item>";
            $exact['lessons'][] = $lessonData;
        }

        $title = $xml($course->translated('title'));
        $zip->addFromString(self::MANIFEST, <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<manifest identifier="course_export" version="1"
  xmlns="http://www.imsproject.org/xsd/imscp_rootv1p1p2"
  xmlns:d2l_2p0="http://desire2learn.com/xsd/d2lcp_v2p0">
  <metadata>
    <schema>IMS Content</schema>
    <schemaversion>1.1</schemaversion>
    <d2l_2p0:metadata><d2l_2p0:title>{$title}</d2l_2p0:title></d2l_2p0:metadata>
  </metadata>
  <organizations default="org">
    <organization identifier="org" structure="hierarchical">
      <title>{$title}</title>{$items}
    </organization>
  </organizations>
  <resources>{$resources}
  </resources>
</manifest>

XML);
        $zip->addFromString(self::EXACT, json_encode($exact, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
        $zip->close();

        return $path;
    }

    // ── Import ───────────────────────────────────────────────────────────

    /**
     * Add a package's lessons to a course, after the lessons it already has.
     *
     * @return array{lessons: int, topics: int, skipped: array<int, string>}
     */
    public function import(Course $course, string $zipPath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException(__('This file is not a zip package.'));
        }

        try {
            $this->guard($zip);

            $lessons = $zip->locateName(self::EXACT) !== false
                ? $this->readExact($zip)
                : $this->readManifest($zip);

            if ($lessons === []) {
                throw new RuntimeException(__('No lessons were found in this package.'));
            }

            return $this->store($course, $lessons, $zip);
        } finally {
            $zip->close();
        }
    }

    /**
     * Copy every lesson, with its items and files, from one course into another.
     *
     * @return array{lessons: int, topics: int, skipped: array<int, string>}
     */
    public function copy(Course $from, Course $to): array
    {
        $disk = Storage::disk('local');
        $report = ['lessons' => 0, 'topics' => 0, 'skipped' => []];
        $position = (int) $to->lessons()->max('position');

        DB::transaction(function () use ($from, $to, $disk, &$report, &$position) {
            foreach ($from->lessons()->with('topics')->get() as $lesson) {
                $copy = $to->lessons()->create(['title_ar' => $lesson->title_ar, 'title_en' => $lesson->title_en, 'position' => ++$position]);
                $report['lessons']++;

                foreach ($lesson->topics as $topic) {
                    $data = $topic->only(['type', 'title_ar', 'title_en', 'body_ar', 'body_en', 'video_url', 'file_name', 'file_mime', 'position']);
                    if ($topic->file_path && $disk->exists($topic->file_path)) {
                        $data['file_path'] = 'lms/topics/'.Str::random(40).'.'.pathinfo($topic->file_path, PATHINFO_EXTENSION);
                        $disk->copy($topic->file_path, $data['file_path']);
                    }
                    $copy->topics()->create($data);
                    $report['topics']++;
                }
            }
        });

        return $report;
    }

    /** Refuse packages that are unreasonably large or built to explode when unpacked. */
    private function guard(ZipArchive $zip): void
    {
        if ($zip->numFiles > self::MAX_ENTRIES) {
            throw new RuntimeException(__('This package has too many files.'));
        }

        $total = 0;
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $total += (int) ($zip->statIndex($index)['size'] ?? 0);
            if ($total > self::MAX_UNPACKED_BYTES) {
                throw new RuntimeException(__('This package is too large.'));
            }
        }
    }

    /**
     * Our own package: the exact description of every lesson and item.
     *
     * @return array<int, array{title: string, topics: array<int, array<string, mixed>>}>
     */
    private function readExact(ZipArchive $zip): array
    {
        $data = json_decode((string) $zip->getFromName(self::EXACT, 20 * 1024 * 1024), true);
        $lessons = [];

        foreach (is_array($data['lessons'] ?? null) ? $data['lessons'] : [] as $lesson) {
            $topics = [];
            foreach (is_array($lesson['topics'] ?? null) ? $lesson['topics'] : [] as $topic) {
                $topics[] = [
                    'title' => $this->text($topic['title'] ?? '', 255),
                    'type' => in_array($topic['type'] ?? '', Topic::TYPES, true) ? $topic['type'] : 'page',
                    'body' => is_string($topic['body'] ?? null) ? mb_substr($topic['body'], 0, 100000) : null,
                    'url' => is_string($topic['url'] ?? null) ? $topic['url'] : null,
                    'file' => is_string($topic['file'] ?? null) ? $topic['file'] : null,
                    'file_name' => is_string($topic['file_name'] ?? null) ? $topic['file_name'] : null,
                ];
            }
            $lessons[] = ['title' => $this->text($lesson['title'] ?? '', 255), 'topics' => $topics];
        }

        return $lessons;
    }

    /**
     * A Brightspace package: modules are lessons, the items inside are topics.
     * A module inside a module becomes its own lesson named "Parent › Child".
     *
     * @return array<int, array{title: string, topics: array<int, array<string, mixed>>}>
     */
    private function readManifest(ZipArchive $zip): array
    {
        $xml = (string) $zip->getFromName(self::MANIFEST, 20 * 1024 * 1024);
        if ($xml === '') {
            throw new RuntimeException(__('The package has no imsmanifest.xml, so it is not a Brightspace content package.'));
        }
        // No document types or entities: blocks external-entity and expansion attacks.
        if (stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) {
            throw new RuntimeException(__('The package manifest could not be read.'));
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $organization = $loaded ? $document->getElementsByTagName('organization')->item(0) : null;
        if (! $organization instanceof DOMElement) {
            throw new RuntimeException(__('The package manifest could not be read.'));
        }

        $resources = [];
        foreach ($document->getElementsByTagName('resource') as $resource) {
            $resources[$resource->getAttribute('identifier')] = $resource->getAttribute('href');
        }

        $lessons = [];
        $walk = function (DOMElement $module, string $prefix) use (&$walk, &$lessons, $resources) {
            $title = trim($prefix.$this->childTitle($module)) ?: 'Lesson';
            $topics = [];
            $nested = [];

            foreach ($this->childItems($module) as $item) {
                if ($this->childItems($item) !== []) {
                    $nested[] = $item;

                    continue;
                }
                $href = $resources[$item->getAttribute('identifierref')] ?? '';
                $topics[] = ['title' => $this->text($this->childTitle($item) ?: 'Topic', 255), 'href' => $href];
            }

            $lessons[] = ['title' => $this->text($title, 255), 'topics' => $topics];
            foreach ($nested as $child) {
                $walk($child, $title.' › ');
            }
        };

        foreach ($this->childItems($organization) as $module) {
            $walk($module, '');
        }

        return $lessons;
    }

    /**
     * @param  array<int, array{title: string, topics: array<int, array<string, mixed>>}>  $lessons
     * @return array{lessons: int, topics: int, skipped: array<int, string>}
     */
    private function store(Course $course, array $lessons, ZipArchive $zip): array
    {
        $report = ['lessons' => 0, 'topics' => 0, 'skipped' => []];
        $position = (int) $course->lessons()->max('position');
        $written = [];

        try {
            DB::transaction(function () use ($course, $lessons, $zip, &$report, &$position, &$written) {
                foreach (array_slice($lessons, 0, self::MAX_LESSONS) as $lessonData) {
                    $title = $lessonData['title'] ?: 'Lesson';
                    /** @var Lesson $lesson */
                    $lesson = $course->lessons()->create(['title_ar' => $title, 'title_en' => $title, 'position' => ++$position]);
                    $report['lessons']++;

                    foreach ($lessonData['topics'] as $index => $topicData) {
                        if ($report['topics'] >= self::MAX_TOPICS) {
                            break 2;
                        }
                        $topic = $this->buildTopic($topicData, $zip, $report, $written);
                        if ($topic) {
                            $lesson->topics()->create($topic + ['position' => $index + 1]);
                            $report['topics']++;
                        }
                    }
                }
            });
        } catch (\Throwable $error) {
            // Nothing half-imported: remove any files already written.
            Storage::disk('local')->delete($written);
            throw $error;
        }

        return $report;
    }

    /**
     * Turn one package item into topic columns, or null when it has to be skipped.
     *
     * @param  array<string, mixed>  $data
     * @param  array{lessons: int, topics: int, skipped: array<int, string>}  $report
     * @param  array<int, string>  $written
     * @return array<string, mixed>|null
     */
    private function buildTopic(array $data, ZipArchive $zip, array &$report, array &$written): ?array
    {
        $title = $data['title'] ?: 'Topic';
        $columns = ['title_ar' => $title, 'title_en' => $title, 'type' => 'page'];

        // ── Our own package: everything is spelled out ──
        if (array_key_exists('type', $data)) {
            $columns['type'] = $data['type'];
            $columns['body_ar'] = $columns['body_en'] = $data['body'];
            if ($this->safeUrl($data['url'])) {
                $columns['video_url'] = $data['url'];
            }
            if ($data['file']) {
                $file = $this->storeFile($zip, $data['file'], $data['file_name']);
                if (! $file) {
                    $report['skipped'][] = $title;

                    return null;
                }
                $written[] = $file['file_path'];
                $columns = $file + $columns;
                if (! in_array($columns['type'], ['drawing'], true)) {
                    $columns['type'] = Topic::typeForMime($file['file_mime']);
                }
            }

            return $columns;
        }

        // ── A Brightspace item: decide from what its resource points at ──
        $href = (string) ($data['href'] ?? '');

        if (preg_match('~^https?://~i', $href)) {
            if (! $this->safeUrl($href)) {
                $report['skipped'][] = $title;

                return null;
            }
            $columns['video_url'] = $href;
            $probe = new Topic(['video_url' => $href]);
            $columns['type'] = $probe->embedUrl() ? 'video' : 'link';

            return $columns;
        }

        if ($href === '') {
            return $columns; // a titled, empty page, as Brightspace shows an item with no file
        }

        $entry = $this->locate($zip, $href);
        if ($entry === null) {
            $report['skipped'][] = $title;

            return null;
        }

        if (preg_match('~\.html?$~i', $entry)) {
            $text = $this->htmlToText((string) $zip->getFromName($entry, 2 * 1024 * 1024));
            $columns['body_ar'] = $columns['body_en'] = $text;

            return $columns;
        }

        $file = $this->storeFile($zip, $entry, basename($entry));
        if (! $file) {
            $report['skipped'][] = $title;

            return null;
        }
        $written[] = $file['file_path'];

        return $file + ['type' => Topic::typeForMime($file['file_mime'])] + $columns;
    }

    /**
     * Copy one file out of the zip into storage under a random name.
     * The name inside the zip is never used as a path on the server.
     *
     * @return array{file_path: string, file_name: string, file_mime: string}|null
     */
    private function storeFile(ZipArchive $zip, string $entry, ?string $originalName): ?array
    {
        $extension = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
        if (! in_array($extension, self::EXTENSIONS, true)) {
            return null;
        }
        $stream = $zip->getStream($entry);
        if (! $stream) {
            return null;
        }

        $path = 'lms/topics/'.Str::random(40).'.'.$extension;
        $disk = Storage::disk('local');
        $disk->writeStream($path, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }

        // The type comes from the file's real contents, not from its name.
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($disk->path($path));
        if (preg_match('~php|html|javascript|x-msdownload|x-sh|svg~i', $mime)) {
            $disk->delete($path);

            return null;
        }

        return ['file_path' => $path, 'file_name' => mb_substr($this->safeName($originalName ?: basename($entry)), -200), 'file_mime' => $mime];
    }

    /** Find a manifest path among the zip's entries. */
    private function locate(ZipArchive $zip, string $href): ?string
    {
        $wanted = ltrim(str_replace('\\', '/', rawurldecode(strtok($href, '?#'))), './');
        if ($wanted === '' || str_contains($wanted, '../')) {
            return null;
        }
        if ($zip->locateName($wanted) !== false) {
            return $wanted;
        }
        $index = $zip->locateName($wanted, ZipArchive::FL_NOCASE);

        return $index !== false ? $zip->getNameIndex($index) : null;
    }

    /** A Brightspace HTML page as plain text with simple formatting marks. */
    private function htmlToText(string $html): string
    {
        $html = preg_replace('~<(script|style|head)\b.*?</\1>~is', '', $html) ?? '';
        $html = preg_replace(['~<h1[^>]*>~i', '~<h2[^>]*>~i', '~<h3[^>]*>~i', '~<li[^>]*>~i'], ["\n\n# ", "\n\n## ", "\n\n### ", "\n- "], $html) ?? '';
        $html = preg_replace('~<(br|/p|/div|/h[1-6]|/li|/tr)\b[^>]*>~i', "\n", $html) ?? '';
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace(["~[ \t]+~", "~\n[ \t]+~", "~\n{3,}~"], [' ', "\n", "\n\n"], $text) ?? '';

        return mb_substr(trim($text), 0, 100000);
    }

    /** @return array<int, DOMElement> */
    private function childItems(DOMElement $parent): array
    {
        $items = [];
        foreach ($parent->childNodes as $node) {
            if ($node instanceof DOMElement && $node->localName === 'item') {
                $items[] = $node;
            }
        }

        return $items;
    }

    private function childTitle(DOMElement $parent): string
    {
        foreach ($parent->childNodes as $node) {
            if ($node instanceof DOMElement && $node->localName === 'title') {
                return trim($node->textContent);
            }
        }

        return '';
    }

    private function safeUrl(mixed $url): bool
    {
        return is_string($url) && strlen($url) <= 500 && str_starts_with(strtolower($url), 'https://') && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    private function safeName(string $name): string
    {
        $name = preg_replace('~[\\\\/:*?"<>|\x00-\x1F]+~u', '_', basename(str_replace('\\', '/', $name))) ?? 'file';

        return trim($name, '. ') ?: 'file';
    }

    private function text(mixed $value, int $max): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }
}
