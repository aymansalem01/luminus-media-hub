<?php

namespace App\Http\Controllers\Lms;

use App\Enums\AccountType;
use App\Http\Controllers\Controller;
use App\Models\Lms\PortfolioItem;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Student portfolios. A student adds their work (a file or a link) and keeps
 * each piece private or shares it with the college. Anyone in the college
 * (students and staff) can open a student's portfolio and see the shared work.
 */
class PortfolioController extends Controller
{
    /** Per file, and in total per student. Big videos belong on YouTube, Vimeo or Drive as links. */
    public const MAX_FILE_KB = 51200;

    public const MAX_TOTAL_BYTES = 200 * 1024 * 1024;

    private const FILE_TYPES = 'jpg,jpeg,png,webp,gif,mp3,wav,m4a,mp4,mov,webm,pdf';

    public function mine(Request $request): View|RedirectResponse
    {
        return $this->show($request, $request->user());
    }

    public function show(Request $request, User $student): View
    {
        $viewer = $request->user();
        $this->ensureCollege($viewer);
        abort_unless($student->account_type === AccountType::SchoolStudent && $student->is_active, 404);
        $isOwner = $viewer->is($student);

        $items = PortfolioItem::where('user_id', $student->id)
            ->when(! $isOwner, fn ($q) => $q->where('visibility', PortfolioItem::VISIBILITY_SHARED))
            ->latest()->get();

        return view('lms.portfolio.show', [
            'student' => $student,
            'items' => $items,
            'isOwner' => $isOwner,
            'program' => $student->lms_program_id ? \App\Models\Lms\Program::find($student->lms_program_id) : null,
            'intake' => $student->lms_intake_id ? \App\Models\Lms\Intake::find($student->lms_intake_id) : null,
            'usedBytes' => $isOwner ? (int) PortfolioItem::where('user_id', $student->id)->sum('file_size') : 0,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->account_type === AccountType::SchoolStudent && $user->is_active, 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'visibility' => ['required', Rule::in([PortfolioItem::VISIBILITY_PRIVATE, PortfolioItem::VISIBILITY_SHARED])],
            'file' => ['nullable', 'required_without:link_url', 'file', 'max:'.self::MAX_FILE_KB, 'mimes:'.self::FILE_TYPES],
            'link_url' => ['nullable', 'required_without:file', 'url:https', 'max:500'],
        ]);

        $item = new PortfolioItem(collect($data)->only(['title', 'description', 'visibility'])->all());
        $item->user_id = $user->id;

        if ($file = $request->file('file')) {
            $used = (int) PortfolioItem::where('user_id', $user->id)->sum('file_size');
            if ($used + $file->getSize() > self::MAX_TOTAL_BYTES) {
                throw ValidationException::withMessages(['file' => __('Your portfolio files are full (:mb MB). Add big videos as a YouTube, Vimeo or Google Drive link instead.', ['mb' => self::MAX_TOTAL_BYTES / 1048576])]);
            }
            $mime = (string) $file->getMimeType(); // from the file's contents, not its name
            $item->kind = match (true) {
                str_starts_with($mime, 'image/') => 'image',
                str_starts_with($mime, 'video/') => 'video',
                str_starts_with($mime, 'audio/') => 'audio',
                default => 'file',
            };
            $item->file_path = $file->store('lms/portfolio/'.$user->id, 'local');
            $item->file_name = mb_substr($file->getClientOriginalName(), 0, 255);
            $item->file_mime = $mime;
            $item->file_size = $file->getSize();
        } else {
            $item->kind = 'link';
            $item->link_url = $data['link_url'];
        }

        $item->save();

        return back()->with('success', __('Added to your portfolio.'));
    }

    public function update(Request $request, PortfolioItem $item): RedirectResponse
    {
        abort_unless($item->user_id === $request->user()->id, 403);

        $item->update($request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'visibility' => ['required', Rule::in([PortfolioItem::VISIBILITY_PRIVATE, PortfolioItem::VISIBILITY_SHARED])],
        ]));

        return back()->with('success', __('Saved.'));
    }

    public function destroy(Request $request, PortfolioItem $item): RedirectResponse
    {
        abort_unless($item->user_id === $request->user()->id, 403);

        if ($item->file_path) {
            Storage::disk('local')->delete($item->file_path);
        }
        $item->delete();

        return back()->with('success', __('Removed from your portfolio.'));
    }

    /** A portfolio file, only for people allowed to see it. */
    public function file(Request $request, PortfolioItem $item): Response
    {
        $viewer = $request->user();
        $this->ensureCollege($viewer);
        abort_unless($item->user_id === $viewer->id || $item->isShared(), 404);
        abort_unless($item->file_path && Storage::disk('local')->exists($item->file_path), 404);

        $path = Storage::disk('local')->path($item->file_path);
        if ($item->canShowInline() && ! $request->boolean('download')) {
            return response()->file($path, ['Content-Type' => $item->file_mime, 'Content-Disposition' => 'inline', 'Cache-Control' => 'private, max-age=3600']);
        }

        return response()->download($path, $item->file_name ?? 'file');
    }

    /** Portfolios are for the college: its students and staff. */
    private function ensureCollege(User $user): void
    {
        abort_unless($user->is_active && $user->account_type->group() === 'school', 403);
    }
}
