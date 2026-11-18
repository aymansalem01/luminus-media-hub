@extends('layouts.lms')

@section('title', __('Analytics'))

@section('content')
    <x-lms.header :title="__('Analytics')" :eyebrow="__('School LMS')">
        <x-slot:description>
            {{ $current ? __('Now: :semester', ['semester' => $current->label()]) : __('No semester is running today.') }}
        </x-slot:description>
    </x-lms.header>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid gap-3 sm:grid-cols-3 xl:grid-cols-6">
            @foreach ($stats as [$label, $value])
                <div class="rounded-2xl bg-paper-50 p-4 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <p class="text-sm text-dust">{{ $label }}</p>
                    <p class="mt-1 font-display text-3xl font-semibold tabular-nums" dir="ltr">{{ number_format($value) }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-lms.bar-list :title="__('Students by program')" :rows="$byProgram" />
            <x-lms.bar-list :title="__('Students by intake')" :rows="$byIntake" :empty="__('No student is in an intake yet.')" />
        </div>

        <x-lms.bar-list :title="$current ? __('Biggest courses in :code', ['code' => $current->code]) : __('Biggest courses')" :rows="$topCourses" :empty="__('No courses have been opened yet.')" />
    </div>
@endsection
