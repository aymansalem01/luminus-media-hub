@extends('layouts.lms')

@section('title', __('My Courses'))

@section('content')
    <x-lms.header :title="__('My Courses')" :eyebrow="__('School LMS')">
    </x-lms.header>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if ($courses->isEmpty() && $past->isEmpty())
            <div class="rounded-2xl bg-paper-50 px-8 py-14 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('You have no courses yet. They appear here once the college adds you.') }}</div>
        @else
            @if ($courses->isNotEmpty())
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($courses as $course) <x-lms.course-card :course="$course" /> @endforeach
                </div>
            @endif
            @if ($past->isNotEmpty())
                <details class="mt-10" @if ($courses->isEmpty()) open @endif>
                    <summary class="cursor-pointer font-display text-lg font-semibold">{{ __('Past semesters') }} <span class="scm-label text-dust" dir="ltr">{{ $past->count() }}</span></summary>
                    <p class="mt-1 text-sm text-dust">{{ __('You can still read these courses and your grades. Submitting and posting are closed.') }}</p>
                    <div class="mt-4 grid gap-4 opacity-80 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($past as $course) <x-lms.course-card :course="$course" /> @endforeach
                    </div>
                </details>
            @endif
        @endif
    </div>
@endsection
