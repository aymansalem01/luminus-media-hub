@extends('layouts.lms')

@section('title', __('Grading Queue'))

@php($fmt = fn ($number) => rtrim(rtrim(number_format((float) $number, 2), '0'), '.'))

@section('content')
    <x-lms.header :title="__('Grading Queue')" :eyebrow="__('School LMS')">
        <x-slot:description>{{ __('Submitted work across your courses. Ungraded work comes first.') }}</x-slot:description>
    </x-lms.header>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        @php($sorted = $submissions->sortBy(fn ($s) => $graded->has($s->assignment->grade_item_id.'-'.$s->student_id) ? 1 : 0))
        <ul class="divide-y divide-paper-200 overflow-hidden rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:divide-ink-700 dark:bg-ink-800 dark:ring-ink-700">
            @forelse ($sorted as $submission)
                @php($entry = $graded->get($submission->assignment->grade_item_id.'-'.$submission->student_id))
                <li class="flex flex-wrap items-center gap-4 px-5 py-4">
                    <span class="min-w-0 flex-1">
                        <x-lms.student-name :student="$submission->student" class="font-medium" />
                        <span class="block truncate text-sm text-dust">{{ $submission->assignment->course->code }} · {{ $submission->assignment->title }}</span>
                    </span>
                    <span class="scm-label text-dust" dir="ltr">{{ $submission->submitted_at->format('j M · H:i') }}</span>
                    @if ($entry)
                        <span class="text-sm font-semibold" dir="ltr">{{ $fmt($entry->score) }} / {{ $fmt($submission->assignment->max_score) }}</span>
                    @else
                        <span class="rounded-full bg-signal/10 px-3 py-1 text-xs text-signal-600">{{ __('Needs grading') }}</span>
                    @endif
                    <a href="{{ route('lms.assignments.grade', [$submission->assignment->course, $submission->assignment, $submission]) }}" class="scm-btn-primary !px-4 !py-1.5 text-xs">{{ $entry ? __('Review') : __('Grade') }}</a>
                </li>
            @empty
                <li class="px-5 py-14 text-center text-dust">{{ __('Nothing has been submitted yet.') }}</li>
            @endforelse
        </ul>
    </div>
@endsection
