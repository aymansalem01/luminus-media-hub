@extends('layouts.academy')

@section('title', $topic ? __('Edit topic') : __('New topic'))

@section('content')
    <x-academy.page-header :title="$topic ? __('Edit topic') : __('New topic')" :eyebrow="$lesson->translated('title')" :back="route('lms.course', $course)" :back-label="$course->translated('title')" />

    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
        <x-academy.panel>
            <form method="POST" enctype="multipart/form-data" class="space-y-5"
                action="{{ $topic ? route('lms.topics.update', [$course, $topic]) : route('lms.topics.store', [$course, $lesson]) }}">
                @csrf
                @if ($topic) @method('PUT') @endif
                <x-academy.field name="title_ar" :label="__('Title in Arabic')" :value="$topic?->title_ar" dir="rtl" required maxlength="255" />
                <x-academy.field name="title_en" :label="__('Title in English')" :value="$topic?->title_en" dir="ltr" required maxlength="255" />
                <x-academy.field name="body_ar" type="textarea" rows="8" :label="__('Text in Arabic')" :value="$topic?->body_ar" dir="rtl" />
                <x-academy.field name="body_en" type="textarea" rows="8" :label="__('Text in English')" :value="$topic?->body_en" dir="ltr" />
                <x-academy.field name="video_url" type="url" :label="__('Video link')" :value="$topic?->video_url" dir="ltr" maxlength="500" placeholder="https://" />
                <x-academy.field name="file" type="file" :label="__('Attachment')"
                    :hint="$topic?->file_name ? __('Current file: :name. Choose a new one to replace it.', ['name' => $topic->file_name]) : __('PDF, Office, images, audio, video or ZIP. Up to 50 MB.')" />
                <button type="submit" class="scm-btn-primary w-full !py-3">{{ __('Save') }}</button>
            </form>
        </x-academy.panel>
    </div>
@endsection
