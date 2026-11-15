@extends('layouts.lms')

@section('title', __('Grade').' · '.$submission->student->name)

@php($fmt = fn ($number) => rtrim(rtrim(number_format((float) $number, 2, '.', ''), '0'), '.'))

@section('content')
    <x-lms.header :title="$submission->student->name" :eyebrow="$assignment->title" :back="route('lms.assignment', [$course, $assignment])" :back-label="__('Submissions')">
        <x-slot:description><span class="scm-label" dir="ltr">{{ __('Submitted :when', ['when' => $submission->submitted_at->format('D j M Y · H:i')]) }}</span></x-slot:description>
    </x-lms.header>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:px-8">
        {{-- The student's work --}}
        <section class="space-y-4">
            <h2 class="scm-label text-dust">{{ __('Submission') }}</h2>
            <div class="rounded-2xl bg-paper-50 p-6 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                @if (filled($submission->text)) <div class="whitespace-pre-line leading-loose" dir="auto">{{ $submission->text }}</div> @endif
                @if ($submission->link_url) <a href="{{ $submission->link_url }}" target="_blank" rel="noopener noreferrer" class="mt-3 block break-all text-signal underline" dir="ltr">{{ $submission->link_url }}</a> @endif
                @if ($submission->file_path) <a href="{{ route('lms.assignments.file', [$course, $assignment, $submission]) }}" class="scm-btn-ghost mt-4">{{ __('Download') }} · {{ $submission->file_name }}</a> @endif
            </div>
        </section>

        {{-- The grade --}}
        <form method="POST" action="{{ route('lms.assignments.grade.save', [$course, $assignment, $submission]) }}" class="space-y-5">
            @csrf
            <h2 class="scm-label text-dust">{{ __('Grade') }}</h2>

            @if ($assignment->rubric)
                <x-lms.rubric :rubric="$assignment->rubric" :selected="old('rubric', $entry?->rubric_selection ?? [])" pick />
                <p class="text-xs text-dust">{{ __('Pick a level for each criterion. Leave the score empty to calculate it from the rubric.') }}</p>
            @endif

            <x-academy.field name="score" type="number" :label="__('Score out of :max', ['max' => $fmt($assignment->max_score)])" :value="$entry?->score !== null ? $fmt($entry->score) : null" dir="ltr" min="0" :max="$assignment->max_score" step="0.01" />
            <x-academy.field name="feedback" type="textarea" rows="6" :label="__('Feedback to the student')" :value="$entry?->feedback" dir="auto" />

            <div class="flex flex-wrap gap-3">
                <button type="submit" name="action" value="release" class="scm-btn-primary flex-1 !py-3">{{ __('Save and release to student') }}</button>
                <button type="submit" name="action" value="save" class="scm-btn-ghost flex-1 !py-3">{{ __('Save as draft') }}</button>
            </div>
            @if ($entry?->isReleased())
                <p class="text-sm text-dust">{{ __('This grade is already visible to the student.') }}</p>
            @endif
        </form>
    </div>
@endsection
