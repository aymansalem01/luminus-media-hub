@extends('layouts.lms')

@section('title', __('Grade').' · '.$submission->student->name)

@php
    $fmt = fn ($number) => rtrim(rtrim(number_format((float) $number, 2, '.', ''), '0'), '.');
    $rubric = $assignment->rubric;
    $selection = old('rubric', $entry?->rubric_selection ?? []);
    // Show the saved score in the box only when it is not simply the rubric's own result.
    $override = null;
    if ($entry?->score !== null) {
        $fromRubric = $rubric && $entry->rubric_selection && $rubric->maxPoints() > 0
            ? round($rubric->pointsFor($entry->rubric_selection) / $rubric->maxPoints() * $assignment->max_score, 2)
            : null;
        if ($fromRubric === null || abs($fromRubric - $entry->score) > 0.001) {
            $override = $fmt($entry->score);
        }
    }
@endphp

@section('content')
    <x-lms.header :title="trim($submission->student->student_number.' '.$submission->student->name)" :eyebrow="$assignment->title" :back="route('lms.assignment', [$course, $assignment])" :back-label="__('Submissions')">
        <x-slot:description><span class="scm-label" dir="ltr">{{ __('Submitted :when', ['when' => $submission->submitted_at->format('D j M Y · H:i')]) }}</span></x-slot:description>
    </x-lms.header>

    <form method="POST" action="{{ route('lms.assignments.grade.save', [$course, $assignment, $submission]) }}"
        class="mx-auto grid max-w-7xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[minmax(0,1fr)_300px] lg:px-8">
        @csrf

        <div class="min-w-0 space-y-8">
            {{-- The student's work --}}
            <section>
                <h2 class="scm-label mb-3 text-dust">{{ __('Submission') }}</h2>
                <div class="rounded-2xl bg-paper-50 p-6 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    @if (filled($submission->text)) <div class="whitespace-pre-line leading-loose" dir="auto">{{ $submission->text }}</div> @endif
                    @if ($submission->link_url) <a href="{{ $submission->link_url }}" target="_blank" rel="noopener noreferrer" class="mt-3 block break-all text-signal underline" dir="ltr">{{ $submission->link_url }}</a> @endif
                    @if ($submission->file_path) <a href="{{ route('lms.assignments.file', [$course, $assignment, $submission]) }}" class="scm-btn-ghost mt-4">{{ __('Download') }} · {{ $submission->file_name }}</a> @endif
                </div>
            </section>

            {{-- The rubric: click a cell to choose the level for each criterion --}}
            @if ($rubric)
                <section>
                    <h2 class="scm-label mb-1 text-dust">{{ __('Rubric') }} · {{ $rubric->title }}</h2>
                    <p class="mb-3 text-xs text-dust">{{ __('Click a cell to select the performance level for each criterion.') }}</p>
                    <x-lms.rubric :rubric="$rubric" :selected="$selection" pick />
                </section>
            @endif
        </div>

        {{-- Score, feedback and save --}}
        <aside class="space-y-5 lg:sticky lg:top-6 lg:self-start">
            @if ($rubric)
                <div id="rubric-score" class="rounded-2xl bg-ink p-5 text-center text-paper"
                    data-assignment-max="{{ $assignment->max_score }}"
                    data-overall='@json(collect($rubric->overall_levels ?? [])->sortBy('range_start')->values())'>
                    <p class="scm-label text-dust-light">{{ __('Score') }}</p>
                    <p class="font-display text-5xl font-bold" dir="ltr"><span data-earned>0</span></p>
                    <p class="text-xs text-dust-light">{{ __('out of') }} <span dir="ltr">{{ $fmt($rubric->maxPoints()) }}</span> {{ __('pts') }}</p>
                    <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-white/10"><div data-bar class="h-full rounded-full bg-signal transition-all" style="width: 0%"></div></div>
                    <p class="mt-2 font-display text-lg font-bold" dir="ltr"><span data-percent>0</span>% · <span data-letter>F</span></p>
                    <p data-overall-name class="text-sm text-dust-light"></p>
                    <p class="mt-2 text-xs text-dust-light"><span data-done dir="ltr">0</span> / <span dir="ltr">{{ count($rubric->criteria) }}</span> {{ __('criteria graded') }}</p>
                    <ul data-breakdown class="mt-3 space-y-1 border-t border-white/10 pt-3 text-start text-xs"></ul>
                </div>
            @endif

            <x-academy.field name="score" type="number" :label="__('Score out of :max', ['max' => $fmt($assignment->max_score)])" :value="$override" dir="ltr" min="0" :max="$assignment->max_score" step="0.01"
                :hint="$rubric ? __('Leave empty to use the rubric score. Type a number to override it.') : null" />
            <x-academy.field name="feedback" type="textarea" rows="6" :label="__('Feedback to the student')" :value="$entry?->feedback" dir="auto" />

            <div class="space-y-3">
                <button type="submit" name="action" value="release" class="scm-btn-primary w-full !py-3">{{ __('Save and release to student') }}</button>
                <button type="submit" name="action" value="save" class="scm-btn-ghost w-full !py-3">{{ __('Save as draft') }}</button>
            </div>
            @if ($entry?->isReleased())
                <p class="text-sm text-dust">{{ __('This grade is already visible to the student.') }}</p>
            @endif
        </aside>
    </form>
@endsection

@if ($rubric)
    @push('scripts')
        <script>
            // Live score panel. The server recalculates the real score on save.
            (function () {
                const grid = document.querySelector('[data-rubric]');
                const panel = document.getElementById('rubric-score');
                if (!grid || !panel) return;
                const max = Number(grid.dataset.max) || 0;
                const overall = JSON.parse(panel.dataset.overall || '[]');
                const letter = (p) => p >= 90 ? 'A' : p >= 80 ? 'B' : p >= 70 ? 'C' : p >= 60 ? 'D' : 'F';
                const round = (n) => Math.round(n * 100) / 100;

                function update() {
                    const picked = [...grid.querySelectorAll('input[type=radio]:checked')];
                    const earned = picked.reduce((sum, input) => sum + (Number(input.dataset.points) || 0), 0);
                    const percent = max > 0 ? Math.round(earned / max * 100) : 0;
                    panel.querySelector('[data-earned]').textContent = round(earned);
                    panel.querySelector('[data-percent]').textContent = percent;
                    panel.querySelector('[data-letter]').textContent = letter(percent);
                    panel.querySelector('[data-bar]').style.width = Math.min(percent, 100) + '%';
                    panel.querySelector('[data-done]').textContent = picked.length;
                    const band = overall.filter((level) => earned >= level.range_start).pop();
                    panel.querySelector('[data-overall-name]').textContent = band ? band.name : '';
                    const list = panel.querySelector('[data-breakdown]');
                    list.replaceChildren(...picked.map((input) => {
                        const item = document.createElement('li');
                        item.className = 'flex justify-between gap-2';
                        const name = document.createElement('span');
                        name.className = 'truncate text-dust-light';
                        name.textContent = input.dataset.criterion;
                        const points = document.createElement('span');
                        points.className = 'shrink-0 font-semibold';
                        points.dir = 'ltr';
                        points.textContent = round(Number(input.dataset.points) || 0);
                        item.append(name, points);
                        return item;
                    }));
                }

                grid.addEventListener('change', update);
                update();
            })();
        </script>
    @endpush
@endif
