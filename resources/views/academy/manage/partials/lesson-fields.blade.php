{{--
    Lesson inputs, shared by "add lesson" and "edit lesson".
    @var \App\Models\Course $course
    @var \App\Models\Lesson|null $lesson
    @var string $idPrefix  Keeps field ids unique when several forms share a page.
    @var bool $live  False when another form on the page was the one submitted.
--}}
@php
    $lesson ??= null;
    $idPrefix ??= 'lesson';
    $live ??= true;

    $isLiveCourse = $course->format !== 'recorded';
    $timezoneLabel = __(config('academy.timezone_label'));

    // Existing links (or the ones just submitted), plus empty rows to fill in.
    $savedLinks = $lesson ? $lesson->links->map(fn ($link) => ['label' => $link->label, 'url' => $link->url])->all() : [];
    $linkRows = $live && is_array(old('links')) ? array_values(old('links')) : $savedLinks;
    $linkRows = array_pad($linkRows, max(count($linkRows) + 1, 2), ['label' => '', 'url' => '']);
@endphp

<div class="grid gap-5 md:grid-cols-2">
    <x-academy.field :live="$live" :id="$idPrefix.'-title_ar'" name="title_ar" :label="__('Title in Arabic')" :value="$lesson?->title_ar" dir="rtl" required maxlength="255" />
    <x-academy.field :live="$live" :id="$idPrefix.'-title_en'" name="title_en" :label="__('Title in English')" :value="$lesson?->title_en" dir="ltr" maxlength="255" />
</div>

{{-- Live session ----------------------------------------------------------- --}}
<details class="group mt-6 rounded-2xl ring-1 ring-paper-300 open:ring-signal/40 dark:ring-ink-600" @if ($isLiveCourse || $lesson?->isLiveSession() || ($live && (old('meeting_url') || old('session_starts_at')))) open @endif>
    <summary class="flex cursor-pointer list-none items-center gap-3 px-5 py-4">
        <span class="flex size-9 items-center justify-center rounded-full bg-signal text-white">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 10l4.55-2.28A1 1 0 0121 8.62v6.76a1 1 0 01-1.45.9L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
        </span>
        <span class="min-w-0 flex-1">
            <span class="block font-display font-semibold">{{ __('Live session') }}</span>
            <span class="block text-xs text-dust">{{ __('Zoom, Teams or Google Meet link, and when it happens.') }}</span>
        </span>
        <svg class="size-5 text-dust transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
    </summary>

    <div class="grid gap-5 border-t border-paper-200 px-5 py-5 md:grid-cols-[1fr_180px] dark:border-ink-700">
        <x-academy.field :live="$live" :id="$idPrefix.'-meeting_url'" name="meeting_url" type="url" class="md:col-span-2"
            :label="__('Meeting link')" :value="$lesson?->meeting_url" dir="ltr" maxlength="2048"
            placeholder="https://zoom.us/j/…"
            :hint="__('Only enrolled students see this link.')" />
        <x-academy.field :live="$live" :id="$idPrefix.'-session_starts_at'" name="session_starts_at" type="datetime-local"
            :label="__('Date and time')" :value="$lesson?->localSessionStart()?->format('Y-m-d\TH:i')" dir="ltr"
            :hint="__('In :city time.', ['city' => $timezoneLabel])" />
        <x-academy.field :live="$live" :id="$idPrefix.'-session_duration_minutes'" name="session_duration_minutes" type="number"
            :label="__('Length (minutes)')" :value="$lesson?->session_duration_minutes ?? 60" min="5" max="600" step="5" dir="ltr" />
    </div>
</details>

{{-- Content -------------------------------------------------------------- --}}
<div class="mt-6 grid gap-5 md:grid-cols-2">
    <x-academy.field :live="$live" :id="$idPrefix.'-content_ar'" name="content_ar" type="textarea" rows="7" :label="__('Lesson text in Arabic')" :value="$lesson?->content_ar" dir="rtl" maxlength="50000" />
    <x-academy.field :live="$live" :id="$idPrefix.'-content_en'" name="content_en" type="textarea" rows="7" :label="__('Lesson text in English')" :value="$lesson?->content_en" dir="ltr" maxlength="50000" />
    <x-academy.field :live="$live" :id="$idPrefix.'-attachment'" name="attachment" type="file" class="md:col-span-2"
        :label="$lesson?->hasAttachment() ? __('Replace attachment') : __('Attachment')"
        accept=".pdf,.txt,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png,.mp3,.mp4"
        :hint="__('Optional. PDF, Office documents, images, MP3 or MP4, up to 20 MB. Videos and audio play inside the lesson.')" />
</div>

{{-- Extra links -------------------------------------------------------------- --}}
<fieldset class="mt-6" data-links>
    <legend class="text-sm font-medium">{{ __('Extra links') }}</legend>
    <p class="mt-1 text-xs text-dust">{{ __('Recordings, slides, Drive folders, reading — anything students should open. Leave a row empty to skip it.') }}</p>

    <div class="mt-4 space-y-3" data-link-rows>
        @foreach ($linkRows as $index => $link)
            <div class="grid gap-3 rounded-2xl bg-white p-3 ring-1 ring-paper-200 sm:grid-cols-[200px_1fr] dark:bg-ink-900 dark:ring-ink-700" data-link-row>
                <x-academy.field :live="$live" :id="$idPrefix.'-links-'.$index.'-label'" :name="'links['.$index.'][label]'" :label="__('Label')" :value="$link['label'] ?? ''" maxlength="120" :placeholder="__('e.g. Session recording')" />
                <x-academy.field :live="$live" :id="$idPrefix.'-links-'.$index.'-url'" :name="'links['.$index.'][url]'" type="url" :label="__('Link')" :value="$link['url'] ?? ''" dir="ltr" maxlength="2048" placeholder="https://" />
            </div>
        @endforeach
    </div>

    <button type="button" class="scm-btn-ghost mt-3 !py-2 text-sm" data-add-link>
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        {{ __('Add another link') }}
    </button>
</fieldset>

@once
    @push('scripts')
        <script>
            // "Add another link": clone the last row with the next index and empty values.
            document.addEventListener('click', (event) => {
                const button = event.target.closest('[data-add-link]');
                if (! button) return;

                const rows = button.closest('[data-links]').querySelector('[data-link-rows]');
                const all = rows.querySelectorAll('[data-link-row]');
                if (all.length >= 10) { button.disabled = true; return; }

                const clone = all[all.length - 1].cloneNode(true);
                const next = all.length;

                clone.querySelectorAll('input').forEach((input) => {
                    input.value = '';
                    input.removeAttribute('aria-invalid');
                    input.name = input.name.replace(/links\[\d+\]/, `links[${next}]`);
                    input.id = input.id.replace(/-links-\d+-/, `-links-${next}-`);
                });
                clone.querySelectorAll('label').forEach((label) => {
                    label.htmlFor = label.htmlFor.replace(/-links-\d+-/, `-links-${next}-`);
                });
                clone.querySelectorAll('[id$="-error"]').forEach((error) => error.remove());

                rows.appendChild(clone);
                clone.querySelector('input').focus();
            });
        </script>
    @endpush
@endonce
