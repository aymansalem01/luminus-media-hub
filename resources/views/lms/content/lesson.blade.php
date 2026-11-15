@extends('layouts.lms')

@section('title', $lesson->translated('title'))

@php
    $typeNames = ['page' => __('Page'), 'file' => __('File'), 'video' => __('Video'), 'image' => __('Image'), 'audio' => __('Audio'), 'link' => __('Link'), 'drawing' => __('Drawing')];
    // What an instructor can put inside the folder.
    $add = [
        ['page', __('Write'), __('A page of text'), 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h5'],
        ['drawing', __('Draw'), __('A drawing or diagram'), 'M4 20l4-1L19 8l-3-3L5 16zM14 7l3 3'],
        ['upload', __('Upload'), __('PDF, video, image, audio or file'), 'M12 16V4M7 9l5-5 5 5M4 20h16'],
        ['link', __('Link'), __('YouTube, Vimeo or any web link'), 'M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1'],
    ];
@endphp

@section('content')
    <x-lms.content-shell :course="$course" :can-teach="$canTeach" :active-lesson="$activeLesson">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <h2 class="flex items-center gap-3 font-display text-2xl font-bold" dir="{{ $lesson->translatedDirection('title') }}">
                <svg class="size-7 shrink-0 text-signal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><path d="M3 19V6h6l2 2h9v3M3 19l3-8h16l-3 8z"/></svg>
                {{ $lesson->translated('title') }}
            </h2>
            @if ($canTeach)
                <div class="flex items-center gap-1 text-xs">
                    @foreach (['up' => '↑', 'down' => '↓'] as $direction => $arrow)
                        <form method="POST" action="{{ route('lms.lessons.move', [$course, $lesson]) }}">
                            @csrf <input type="hidden" name="direction" value="{{ $direction }}">
                            <button type="submit" class="scm-btn-ghost !px-3 !py-1.5" aria-label="{{ $direction === 'up' ? __('Move up') : __('Move down') }}" title="{{ $direction === 'up' ? __('Move up') : __('Move down') }}">{{ $arrow }}</button>
                        </form>
                    @endforeach
                    <form method="POST" action="{{ route('lms.lessons.destroy', [$course, $lesson]) }}" onsubmit="return confirm(@js(__('Delete this lesson and all its topics?')))">
                        @csrf @method('DELETE')
                        <button type="submit" class="scm-btn-ghost !px-3 !py-1.5 hover:!border-signal hover:text-signal-600">{{ __('Delete') }}</button>
                    </form>
                </div>
            @endif
        </div>

        @if ($canTeach)
            {{-- Add something to this folder --}}
            <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($add as [$kind, $label, $hint, $icon])
                    <a href="{{ route('lms.topics.create', [$course, $lesson, 'kind' => $kind]) }}" class="flex items-center gap-3 rounded-2xl border border-dashed border-paper-300 p-4 transition hover:border-signal hover:bg-signal/5 dark:border-ink-600">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-signal/10 text-signal">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                        </span>
                        <span><span class="block font-medium">{{ $label }}</span><span class="block text-xs text-dust">{{ $hint }}</span></span>
                    </a>
                @endforeach
            </div>
        @endif

        <ul class="mt-6 divide-y divide-paper-200 overflow-hidden rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:divide-ink-700 dark:bg-ink-800 dark:ring-ink-700">
            @forelse ($lesson->topics as $topic)
                <li class="flex items-center gap-3 px-5 py-3">
                    <a href="{{ route('lms.topic', [$course, $topic]) }}" class="min-w-0 flex-1 hover:text-signal">
                        <span class="block truncate font-medium" dir="{{ $topic->translatedDirection('title') }}">{{ $topic->translated('title') }}</span>
                        <span class="scm-label text-dust">{{ $typeNames[$topic->type] ?? $topic->type }}</span>
                    </a>
                    @if ($canTeach)
                        @foreach (['up' => '↑', 'down' => '↓'] as $direction => $arrow)
                            <form method="POST" action="{{ route('lms.topics.move', [$course, $topic]) }}">
                                @csrf <input type="hidden" name="direction" value="{{ $direction }}">
                                <button type="submit" class="px-1.5 text-dust hover:text-signal" aria-label="{{ $direction === 'up' ? __('Move up') : __('Move down') }}">{{ $arrow }}</button>
                            </form>
                        @endforeach
                        <a href="{{ route('lms.topics.edit', [$course, $topic]) }}" class="text-sm text-dust underline decoration-signal underline-offset-4">{{ __('Edit') }}</a>
                    @endif
                </li>
            @empty
                <li class="px-5 py-12 text-center text-dust">{{ $canTeach ? __('This lesson is empty. Add something above.') : __('No topics yet.') }}</li>
            @endforelse
        </ul>

        @if ($canTeach)
            <details class="mt-6 rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                <summary class="cursor-pointer list-none px-5 py-3 text-sm text-dust">{{ __('Rename lesson') }}</summary>
                <form method="POST" action="{{ route('lms.lessons.update', [$course, $lesson]) }}" class="grid gap-4 border-t border-paper-200 p-5 dark:border-ink-700 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                    @csrf @method('PUT')
                    <x-academy.field name="title_ar" :label="__('Title in Arabic')" :value="$lesson->title_ar" dir="rtl" maxlength="255" />
                    <x-academy.field name="title_en" :label="__('Title in English')" :value="$lesson->title_en" dir="ltr" maxlength="255" />
                    <button type="submit" class="scm-btn-primary">{{ __('Save') }}</button>
                </form>
            </details>
        @endif
    </x-lms.content-shell>
@endsection
