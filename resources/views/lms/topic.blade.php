@extends('layouts.academy')

@section('title', $topic->translated('title'))

@section('content')
    <x-academy.page-header :title="$topic->translated('title')" :eyebrow="$topic->lesson->translated('title')" :back="route('lms.course', $course)" :back-label="$course->translated('title')">
        @if ($canTeach)
            <x-slot:actions>
                <a href="{{ route('lms.topics.edit', [$course, $topic]) }}" class="scm-btn-ghost">{{ __('Edit') }}</a>
                <form method="POST" action="{{ route('lms.topics.destroy', [$course, $topic]) }}" onsubmit="return confirm(@js(__('Delete this topic?')))">
                    @csrf @method('DELETE')
                    <button type="submit" class="scm-btn-ghost hover:!border-signal hover:text-signal-600">{{ __('Delete') }}</button>
                </form>
            </x-slot:actions>
        @endif
    </x-academy.page-header>

    <article class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
        @include('admin.partials.flash')

        @if ($topic->video_url)
            <a href="{{ $topic->video_url }}" target="_blank" rel="noopener noreferrer" class="scm-btn-primary mb-6">{{ __('Watch the video') }}</a>
        @endif

        @if (filled($topic->translated('body')))
            <div class="whitespace-pre-line text-lg leading-loose" dir="{{ $topic->translatedDirection('body') }}">{{ $topic->translated('body') }}</div>
        @endif

        @if ($topic->file_path)
            <a href="{{ route('lms.topic.file', [$course, $topic]) }}" class="mt-8 flex items-center justify-between gap-4 rounded-2xl bg-paper-50 px-5 py-4 ring-1 ring-paper-200 transition hover:ring-signal dark:bg-ink-800 dark:ring-ink-700">
                <span class="truncate" dir="ltr">{{ $topic->file_name }}</span>
                <span class="text-sm font-medium text-signal">{{ __('Download') }}</span>
            </a>
        @endif
    </article>
@endsection
