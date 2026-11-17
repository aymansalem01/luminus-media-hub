@extends('layouts.lms')

@section('title', __('Results').' · '.$quiz->title)

@php($fmt = fn ($number) => rtrim(rtrim(number_format((float) $number, 2, '.', ''), '0'), '.'))

@section('content')
    <x-lms.header :title="$quiz->title" :eyebrow="$course->code.' · '.__('Results')" :back="route('lms.quizzes', $course)" :back-label="__('Quizzes')">
        <x-slot:actions>
            <a href="{{ route('lms.quizzes.edit', [$course, $quiz]) }}" class="scm-btn-ghost">{{ __('Edit quiz') }}</a>
            <form method="POST" action="{{ route('lms.quizzes.release', [$course, $quiz]) }}" onsubmit="return confirm(@js(__('Release this quiz\'s grades to the students?')))">
                @csrf
                <button type="submit" class="scm-btn-primary">{{ __('Release grades') }}</button>
            </form>
        </x-slot:actions>
    </x-lms.header>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        @include('admin.partials.flash')

        <ul class="divide-y divide-paper-200 overflow-hidden rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:divide-ink-700 dark:bg-ink-800 dark:ring-ink-700">
            @forelse ($students as $student)
                @php($mine = $attempts->get($student->id))
                @php($best = $mine?->first())
                @php($entry = $entries->get($student->id))
                <li class="flex flex-wrap items-center gap-4 px-5 py-3">
                    <span class="min-w-0 flex-1">
                        <x-lms.student-name :student="$student" class="font-medium" />
                        <span class="scm-label text-dust">{{ $mine ? trans_choice(':count attempt|:count attempts', $mine->count(), ['count' => $mine->count()]) : __('Not taken') }}</span>
                    </span>
                    @if ($best)
                        @if ($mine->sum(fn ($attempt) => $attempt->pendingManualCount()) > 0)
                            <span class="rounded-full bg-signal/10 px-3 py-1 text-xs text-signal-600">{{ __('Needs marking') }}</span>
                        @endif
                        <span class="font-semibold" dir="ltr">{{ $fmt($best->score) }} / {{ $fmt($best->max_score) }}</span>
                        <span @class(['rounded-full px-3 py-1 text-xs', 'bg-signal text-white' => $entry?->isReleased(), 'bg-paper-200 dark:bg-ink-700' => ! $entry?->isReleased()])>{{ $entry?->isReleased() ? __('Released') : __('Draft grade') }}</span>
                        <a href="{{ route('lms.quizzes.attempt', [$course, $quiz, $best]) }}" class="scm-btn-primary !px-4 !py-1.5 text-xs">{{ __('Review') }}</a>
                    @endif
                </li>
            @empty
                <li class="px-5 py-10 text-center text-dust">{{ __('No students are enrolled in this course yet.') }}</li>
            @endforelse
        </ul>
    </div>
@endsection
