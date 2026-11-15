@extends('layouts.lms')

@section('title', __('Quizzes'))

@section('content')
    @include('lms.partials.course-header')

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        @include('admin.partials.flash')

        @if ($canTeach)
            <div class="mb-6 flex justify-end">
                <a href="{{ route('lms.quizzes.create', $course) }}" class="scm-btn-primary">{{ __('New quiz') }}</a>
            </div>
        @endif

        <div class="space-y-4">
            @forelse ($quizzes as $quiz)
                <a href="{{ $canTeach ? route('lms.quizzes.edit', [$course, $quiz]) : route('lms.quiz', [$course, $quiz]) }}" class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 transition hover:ring-signal dark:bg-ink-800 dark:ring-ink-700">
                    <div class="min-w-0">
                        <p class="font-display text-lg font-semibold">{{ $quiz->title }}</p>
                        <p class="scm-label mt-1 text-dust" dir="ltr">
                            {{ trans_choice(':count question|:count questions', $quiz->questions_count, ['count' => $quiz->questions_count]) }}
                            @if ($quiz->time_limit_minutes) · {{ $quiz->time_limit_minutes }}′ @endif
                            @if ($quiz->due_at) · {{ __('Due') }} {{ $quiz->due_at->format('D j M · H:i') }} @endif
                        </p>
                    </div>
                    <div class="flex items-center gap-2 text-sm">
                        @if ($canTeach)
                            @unless ($quiz->isPublished()) <span class="rounded-full bg-paper-200 px-3 py-1 text-xs dark:bg-ink-700">{{ __('Draft') }}</span> @endunless
                            <span class="text-dust">{{ trans_choice(':count attempt|:count attempts', $quiz->attempts->count(), ['count' => $quiz->attempts->count()]) }}</span>
                        @elseif ($quiz->attempts->contains(fn ($attempt) => $attempt->isSubmitted()))
                            <span class="rounded-full bg-paper-200 px-3 py-1 text-xs dark:bg-ink-700">{{ __('Taken') }}</span>
                        @else
                            <span class="rounded-full border border-paper-300 px-3 py-1 text-xs dark:border-ink-600">{{ __('Not taken') }}</span>
                        @endif
                    </div>
                </a>
            @empty
                <p class="rounded-2xl bg-paper-50 px-8 py-12 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('No quizzes yet.') }}</p>
            @endforelse
        </div>
    </div>
@endsection
