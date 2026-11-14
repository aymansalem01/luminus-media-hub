@extends('layouts.academy')

@section('title', __('Manage courses'))

@section('content')
    <x-academy.page-header :title="__('Courses')" :eyebrow="__('Manage')">
        <x-slot:description>
            @if (auth()->user()->isAdmin())
                {{ __('Every course in the academy.') }}
            @else
                {{ __('The courses you teach.') }}
            @endif
        </x-slot:description>
        <x-slot:actions>
            @can('manageEnrollments', \App\Models\Course::class)
                <a href="{{ route('academy.manage.enrollments') }}" class="scm-btn-ghost">{{ __('Student access') }}</a>
            @endcan
            @can('create', \App\Models\Course::class)
                <a href="{{ route('academy.manage.create') }}" class="scm-btn-primary">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    {{ __('New course') }}
                </a>
            @endcan
        </x-slot:actions>
    </x-academy.page-header>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        @if ($courses->isEmpty())
            <div class="scm-frame rounded-3xl bg-paper-50 px-8 py-16 text-center ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                <p class="scm-label text-dust">{{ __('Standby') }}</p>
                <p class="mt-3 font-display text-xl font-semibold">{{ __('No courses yet.') }}</p>
                <a href="{{ route('academy.manage.create') }}" class="scm-btn-primary mt-6">{{ __('Create the first course') }}</a>
            </div>
        @else
            <ul class="divide-y divide-paper-200 overflow-hidden rounded-3xl bg-paper-50 ring-1 ring-paper-200 dark:divide-ink-700 dark:bg-ink-800 dark:ring-ink-700">
                @foreach ($courses as $course)
                    <li class="flex flex-col gap-5 p-5 sm:p-6 lg:flex-row lg:items-center">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-academy.status-pill :status="$course->status" />
                                <span class="text-xs text-dust">
                                    {{ __(\App\Models\Course::categories()[$course->category] ?? $course->category) }}
                                    · {{ __(\App\Models\Course::formats()[$course->format] ?? $course->format) }}
                                </span>
                            </div>
                            <p class="mt-2 font-display text-lg font-semibold leading-snug" dir="{{ $course->translatedDirection('title') }}">{{ $course->translated('title') }}</p>
                        </div>

                        <dl class="flex gap-8 text-sm">
                            <div>
                                <dt class="text-xs text-dust">{{ __('Modules') }}</dt>
                                <dd class="font-display font-semibold" dir="ltr">{{ $course->modules_count }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-dust">{{ __('Students') }}</dt>
                                <dd class="font-display font-semibold" dir="ltr">{{ $course->enrollments_count }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-dust">{{ __('Fee') }}</dt>
                                <dd class="font-display font-semibold" dir="ltr">{{ $course->price_cents === 0 ? __('Free') : '$'.number_format($course->price_cents / 100, 2) }}</dd>
                            </div>
                        </dl>

                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('academy.manage.content', $course) }}" class="scm-btn bg-ink !py-2 text-paper hover:bg-ink-700 dark:bg-paper dark:text-ink dark:hover:bg-white">{{ __('Content') }}</a>
                            <a href="{{ route('academy.manage.edit', $course) }}" class="scm-btn-ghost !py-2">{{ __('Details') }}</a>
                            <a href="{{ route('academy.course', $course) }}" class="scm-btn-ghost !py-2" title="{{ __('View course page') }}">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                <span class="sr-only">{{ __('View course page') }}</span>
                            </a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
