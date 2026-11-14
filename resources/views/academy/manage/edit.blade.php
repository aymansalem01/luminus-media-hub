@extends('layouts.academy')

@section('title', __('Edit course'))

@section('content')
    <x-academy.page-header :title="$course->translated('title')" :eyebrow="__('Course details')" :back="route('academy.manage.index')" :back-label="__('Courses')">
        <x-slot:actions>
            <a href="{{ route('academy.manage.content', $course) }}" class="scm-btn-ghost">{{ __('Modules and lessons') }}</a>
            <a href="{{ route('academy.course', $course) }}" class="scm-btn-ghost">{{ __('View course page') }}</a>
        </x-slot:actions>
    </x-academy.page-header>

    <form method="POST" action="{{ route('academy.manage.update', $course) }}" class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        @csrf
        @method('PUT')
        @include('academy.manage.partials.course-form', ['course' => $course])
    </form>
@endsection
