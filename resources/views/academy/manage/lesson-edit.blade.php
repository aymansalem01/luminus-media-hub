@extends('layouts.academy')

@section('title', __('Edit lesson'))

@section('content')
    <x-academy.page-header :title="$lesson->title_ar" :eyebrow="__('Edit lesson')" :back="route('academy.manage.content', $course)" :back-label="$course->translated('title')">
        <x-slot:actions>
            <a href="{{ route('academy.learn.lesson', [$course, $lesson]) }}" class="scm-btn-ghost">{{ __('Preview as learner') }}</a>
        </x-slot:actions>
    </x-academy.page-header>

    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
        @if ($lesson->hasAttachment())
            <div class="mb-6 flex flex-wrap items-center gap-4 rounded-3xl bg-ink p-5 text-paper">
                <span class="flex size-12 items-center justify-center rounded-2xl bg-ink-700 font-mono text-xs uppercase tracking-wider" dir="ltr">
                    {{ strtolower(pathinfo((string) $lesson->file_original_name, PATHINFO_EXTENSION)) ?: 'file' }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="scm-label text-dust">{{ __('Current attachment') }}</p>
                    <p class="mt-1 truncate" dir="ltr">{{ $lesson->downloadName() }}</p>
                </div>
                <a href="{{ route('academy.manage.lessons.download', [$course, $lesson]) }}" class="scm-btn-light !py-2">{{ __('Download') }}</a>
            </div>
        @endif

        <form method="POST" enctype="multipart/form-data" action="{{ route('academy.manage.lessons.update', [$course, $lesson]) }}">
            @csrf
            @method('PUT')
            <x-academy.panel>
                @include('academy.manage.partials.lesson-fields', ['lesson' => $lesson, 'idPrefix' => 'lesson'])
            </x-academy.panel>
            <div class="mt-6 flex flex-wrap items-center gap-3">
                <button type="submit" class="scm-btn-primary !px-7 !py-3">{{ __('Save changes') }}</button>
                <a href="{{ route('academy.manage.content', $course) }}" class="scm-btn-ghost !px-7 !py-3">{{ __('Cancel') }}</a>
            </div>
        </form>
    </div>
@endsection
