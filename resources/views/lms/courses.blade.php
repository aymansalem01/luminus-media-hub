@extends('layouts.lms')

@section('title', __('My Courses'))

@section('content')
    <x-lms.header :title="__('My Courses')" :eyebrow="__('School LMS')">
        @can('administer', \App\Models\Lms\Course::class)
            <x-slot:actions><a href="{{ route('lms.admin.index') }}" class="scm-btn-primary">{{ __('Manage courses') }}</a></x-slot:actions>
        @endcan
    </x-lms.header>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if ($courses->isEmpty())
            <div class="rounded-2xl bg-paper-50 px-8 py-14 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('You have no courses yet. They appear here once the college adds you.') }}</div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($courses as $course) <x-lms.course-card :course="$course" /> @endforeach
            </div>
        @endif
    </div>
@endsection
