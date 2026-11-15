@extends('layouts.lms')

@section('title', $topic->translated('title'))

@php($fileUrl = $topic->file_path ? route('lms.topic.file', [$course, $topic]) : null)

@section('content')
    <x-lms.content-shell :course="$course" :can-teach="$canTeach" :active-lesson="$activeLesson" :active-topic="$activeTopic">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <a href="{{ route('lms.lesson', [$course, $topic->lesson]) }}" class="scm-label text-dust hover:text-signal">{{ $topic->lesson->translated('title') }}</a>
                <h2 class="mt-1 font-display text-2xl font-bold" dir="{{ $topic->translatedDirection('title') }}">{{ $topic->translated('title') }}</h2>
            </div>
            @if ($canTeach)
                <div class="flex items-center gap-2">
                    <a href="{{ route('lms.topics.edit', [$course, $topic]) }}" class="scm-btn-ghost !px-4 !py-1.5 text-xs">{{ __('Edit') }}</a>
                    <form method="POST" action="{{ route('lms.topics.destroy', [$course, $topic]) }}" onsubmit="return confirm(@js(__('Delete this topic?')))">
                        @csrf @method('DELETE')
                        <button type="submit" class="scm-btn-ghost !px-4 !py-1.5 text-xs hover:!border-signal hover:text-signal-600">{{ __('Delete') }}</button>
                    </form>
                </div>
            @endif
        </div>

        <div class="mt-6 space-y-6">
            {{-- Shown right in the page, by kind --}}
            @if ($topic->type === 'video' && $topic->embedUrl())
                <div class="aspect-video overflow-hidden rounded-2xl bg-black">
                    <iframe src="{{ $topic->embedUrl() }}" class="size-full" title="{{ $topic->translated('title') }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"
                        sandbox="allow-scripts allow-same-origin allow-presentation" allow="fullscreen; picture-in-picture" allowfullscreen></iframe>
                </div>
            @elseif ($topic->type === 'video' && $fileUrl && $topic->canShowInline())
                <video controls preload="metadata" class="max-h-[70vh] w-full rounded-2xl bg-black" src="{{ $fileUrl }}"></video>
            @elseif ($topic->type === 'video' && $topic->video_url)
                <video controls preload="metadata" class="max-h-[70vh] w-full rounded-2xl bg-black" src="{{ $topic->video_url }}"></video>
            @elseif (in_array($topic->type, ['image', 'drawing'], true) && $fileUrl && $topic->canShowInline())
                <img src="{{ $fileUrl }}" alt="{{ $topic->translated('title') }}" class="max-h-[80vh] w-full rounded-2xl bg-white object-contain ring-1 ring-paper-200 dark:ring-ink-700">
            @elseif ($topic->type === 'audio' && $fileUrl && $topic->canShowInline())
                <audio controls preload="metadata" class="w-full" src="{{ $fileUrl }}"></audio>
            @elseif ($topic->isPdf())
                <iframe src="{{ $fileUrl }}" class="h-[80vh] w-full rounded-2xl bg-white ring-1 ring-paper-200 dark:ring-ink-700" title="{{ $topic->translated('title') }}"></iframe>
            @elseif ($topic->type === 'link' && $topic->video_url)
                <a href="{{ $topic->video_url }}" target="_blank" rel="noopener noreferrer" class="flex items-center justify-between gap-4 rounded-2xl bg-paper-50 px-5 py-4 ring-1 ring-paper-200 transition hover:ring-signal dark:bg-ink-800 dark:ring-ink-700">
                    <span class="truncate" dir="ltr">{{ $topic->video_url }}</span>
                    <span class="shrink-0 text-sm font-medium text-signal">{{ __('Open link') }}</span>
                </a>
            @endif

            @if (filled($topic->translated('body')))
                <div class="lms-prose max-w-none text-lg leading-loose" dir="{{ $topic->translatedDirection('body') }}">{!! $topic->bodyHtml() !!}</div>
            @endif

            @if ($fileUrl)
                <a href="{{ route('lms.topic.file', [$course, $topic, 'download' => 1]) }}" class="flex items-center justify-between gap-4 rounded-2xl bg-paper-50 px-5 py-4 ring-1 ring-paper-200 transition hover:ring-signal dark:bg-ink-800 dark:ring-ink-700">
                    <span class="truncate" dir="ltr">{{ $topic->file_name }}</span>
                    <span class="shrink-0 text-sm font-medium text-signal">{{ __('Download') }}</span>
                </a>
            @endif
        </div>

        {{-- Previous / next inside the lesson --}}
        <div class="mt-10 flex items-center justify-between gap-4 border-t border-paper-200 pt-5 text-sm dark:border-ink-700">
            @if ($previous)
                <a href="{{ route('lms.topic', [$course, $previous]) }}" class="flex min-w-0 items-center gap-2 text-dust hover:text-signal">
                    <svg class="size-4 shrink-0 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5m6 6l-6-6 6-6"/></svg>
                    <span class="truncate">{{ $previous->translated('title') }}</span>
                </a>
            @else <span></span> @endif
            @if ($next)
                <a href="{{ route('lms.topic', [$course, $next]) }}" class="flex min-w-0 items-center gap-2 text-dust hover:text-signal">
                    <span class="truncate">{{ $next->translated('title') }}</span>
                    <svg class="size-4 shrink-0 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            @endif
        </div>
    </x-lms.content-shell>
@endsection
