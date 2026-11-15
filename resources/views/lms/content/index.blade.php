@extends('layouts.lms')

@section('title', __('Content'))

@section('content')
    <x-lms.content-shell :course="$course" :can-teach="$canTeach">
        <h2 class="font-display text-2xl font-bold" dir="{{ $course->translatedDirection('title') }}">{{ $course->translated('title') }}</h2>
        <p class="mt-1 text-sm text-dust">
            {{ trans_choice(':count lesson|:count lessons', $course->lessons->count(), ['count' => $course->lessons->count()]) }}
            · {{ trans_choice(':count item|:count items', $course->lessons->sum(fn ($lesson) => $lesson->topics->count()), ['count' => $course->lessons->sum(fn ($lesson) => $lesson->topics->count())]) }}
        </p>

        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            @forelse ($course->lessons as $lesson)
                <a href="{{ route('lms.lesson', [$course, $lesson]) }}" class="flex items-center gap-4 rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 transition hover:ring-signal dark:bg-ink-800 dark:ring-ink-700">
                    <svg class="size-9 shrink-0 text-signal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h6l2 2h10v11H3z"/></svg>
                    <span class="min-w-0">
                        <span class="block truncate font-display text-lg font-semibold" dir="{{ $lesson->translatedDirection('title') }}">{{ $lesson->translated('title') }}</span>
                        <span class="text-sm text-dust">{{ trans_choice(':count item|:count items', $lesson->topics->count(), ['count' => $lesson->topics->count()]) }}</span>
                    </span>
                </a>
            @empty
                <p class="rounded-2xl bg-paper-50 px-8 py-12 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700 sm:col-span-2">
                    {{ $canTeach ? __('Start by adding a lesson from the panel beside this.') : __('No content has been added yet.') }}
                </p>
            @endforelse
        </div>
    </x-lms.content-shell>
@endsection
