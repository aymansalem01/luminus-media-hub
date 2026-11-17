@extends('layouts.lms')

@section('title', $course->code)

@section('content')
    <x-lms.header :title="$course->translated('title')" :eyebrow="$course->code" :back="route('lms.admin.index')" :back-label="__('Manage courses')">
        <x-slot:actions><a href="{{ route('lms.course', $course) }}" class="scm-btn-ghost">{{ __('Open course') }}</a></x-slot:actions>
    </x-lms.header>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-2 lg:px-8">
        <div class="lg:col-span-2">@include('admin.partials.flash')</div>

        <x-academy.panel :title="__('Details')">
            <form method="POST" action="{{ route('lms.admin.update', $course) }}" class="space-y-4">
                @csrf @method('PUT')
                @include('lms.admin.course-fields')
                <button type="submit" class="scm-btn-primary">{{ __('Save') }}</button>
            </form>
        </x-academy.panel>

        <div class="space-y-8">
            @foreach (['instructors' => __('Instructors'), 'students' => __('Students')] as $kind => $title)
                <x-academy.panel :title="$title.' · '.$course->{$kind}->count()">
                    <form method="POST" action="{{ route('lms.admin.members.add', [$course, $kind]) }}" class="flex items-end gap-3">
                        @csrf
                        <x-academy.field name="email" type="email" :label="__('Add by email')" dir="ltr" required maxlength="255" class="flex-1" :id="'email-'.$kind" :live="old('_kind') === $kind" />
                        <input type="hidden" name="_kind" value="{{ $kind }}">
                        <button type="submit" class="scm-btn-primary">{{ __('Add') }}</button>
                    </form>
                    <ul class="mt-5 max-h-80 divide-y divide-paper-200 overflow-y-auto dark:divide-ink-700">
                        @foreach ($course->{$kind}->sortBy(fn ($member) => [$member->student_number === null, $member->student_number, $member->name]) as $member)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <span class="min-w-0">
                                    <x-lms.student-name :student="$member" class="font-medium" />
                                    <span class="block truncate text-sm text-dust" dir="ltr">{{ $member->email }}</span>
                                </span>
                                <form method="POST" action="{{ route('lms.admin.members.remove', [$course, $kind, $member]) }}" onsubmit="return confirm(@js(__('Remove this person from the course?')))">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="scm-btn-ghost !px-4 !py-1.5 text-xs hover:!border-signal hover:text-signal-600">{{ __('Remove') }}</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </x-academy.panel>
            @endforeach
        </div>
    </div>
@endsection
