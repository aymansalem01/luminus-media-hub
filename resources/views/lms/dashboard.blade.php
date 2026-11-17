@extends('layouts.lms')

@section('title', __('Dashboard'))

@php
    $icon = [
        'courses' => 'M4 5a2 2 0 012-2h13v16H6a2 2 0 00-2 2zM4 19V5M8 7h7',
        'tasks' => 'M9 4h6l1 2h3v15H5V6h3zM9 12l2 2 4-4',
        'trend' => 'M3 17l6-6 4 4 8-8M15 7h6v6',
        'live' => 'M15 10l5-3v10l-5-3zM3 6h12v12H3z',
        'people' => 'M16 19v-1a4 4 0 00-4-4H7a4 4 0 00-4 4v1M9.5 10a3.5 3.5 0 100-7 3.5 3.5 0 000 7z',
        'program' => 'M12 3l10 5-10 5L2 8zM6 10.5V16c0 1.5 3 3 6 3s6-1.5 6-3v-5.5',
    ];
    $firstName = \Illuminate\Support\Str::before(auth()->user()->name, ' ');
    $heading = [
        'student' => [__("Here's what's happening in your courses today."), __('Welcome back, :name', ['name' => $firstName])],
        'instructor' => [__("Hello, :name. Here's your class overview.", ['name' => $firstName]), __('Instructor Dashboard')],
        'admin' => [__('Platform overview and management tools.'), __('Admin Dashboard')],
    ][$role];
@endphp

@section('content')
    <div class="mx-auto max-w-7xl space-y-12 px-4 py-8 sm:px-6 lg:px-8">
        {{-- Welcome --}}
        <div>
            <p class="scm-label flex items-center gap-2 text-signal"><span class="inline-block h-px w-8 bg-signal" aria-hidden="true"></span>{{ $heading[0] }}</p>
            <h1 class="mt-2 font-display text-3xl font-bold leading-tight tracking-tight">{{ $heading[1] }}</h1>
        </div>

        {{-- Stats --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ($stats as [$label, $value, $statIcon])
                <x-lms.stat :label="$label" :value="$value" :icon="$icon[$statIcon]" />
            @endforeach
        </div>

        @include('admin.partials.flash')
        @include('lms.partials.noticeboard')

        {{-- My Courses: big title beside the cards --}}
        <section class="flex flex-col items-start gap-8 lg:flex-row lg:gap-12">
            <div class="min-w-0 shrink-0 space-y-4 lg:w-72">
                <p class="scm-label flex items-center gap-2 text-signal"><span class="inline-block h-px w-8 bg-signal" aria-hidden="true"></span>{{ __('LMS:Courses') }}</p>
                <h2 class="font-display text-4xl font-bold leading-[1.05] tracking-tight xl:text-5xl">{{ $role === 'admin' ? __('All Courses.') : __('My Courses.') }}</h2>
                <p class="text-sm text-dust" dir="ltr">{{ $courses->count() }}</p>
                <a href="{{ route('lms.courses') }}" class="scm-label inline-flex items-center gap-1.5 text-dust hover:text-ink dark:hover:text-paper">
                    {{ __('View all') }}
                    <svg class="size-3 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </div>
            <div class="min-w-0 flex-1">
                @if ($courses->isEmpty())
                    <div class="rounded-2xl bg-paper-50 px-8 py-14 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('You have no courses yet. They appear here once the college adds you.') }}</div>
                @else
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($courses->take(6) as $course) <x-lms.course-card :course="$course" /> @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- Sessions and grades --}}
        <section class="flex flex-col items-start gap-8 lg:flex-row lg:gap-12">
            <div class="min-w-0 shrink-0 space-y-4 lg:w-72">
                <p class="scm-label flex items-center gap-2 text-signal"><span class="inline-block h-px w-8 bg-signal" aria-hidden="true"></span>{{ __('Schedule') }}</p>
                <h2 class="font-display text-4xl font-bold leading-[1.05] tracking-tight xl:text-5xl">{{ __('Coming up.') }}</h2>
            </div>
            <div class="grid min-w-0 flex-1 gap-6 md:grid-cols-2">
                <div class="rounded-2xl bg-paper-50 p-6 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <h3 class="scm-label text-dust">{{ __('Upcoming Sessions') }}</h3>
                    @forelse ($upcoming as $session)
                        <div class="mt-4 flex items-center justify-between gap-3 border-t border-paper-200 pt-4 dark:border-ink-700">
                            <div class="min-w-0">
                                <p class="truncate font-medium">{{ $session->title }}</p>
                                <p class="truncate text-sm text-dust">{{ $session->course->translated('title') }}</p>
                                <p class="scm-label mt-1 text-dust" dir="ltr">{{ $session->starts_at->format('D j M · H:i') }}</p>
                            </div>
                            <a href="{{ route('lms.live.join', [$session->course, $session]) }}" target="_blank" rel="noopener" class="scm-btn-primary shrink-0 !px-4 !py-2 text-sm">{{ __('Join') }}</a>
                        </div>
                    @empty
                        <p class="mt-4 text-sm text-dust">{{ __('No live classes scheduled.') }}</p>
                    @endforelse
                </div>
                <div class="rounded-2xl bg-paper-50 p-6 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <h3 class="scm-label text-dust">{{ $role === 'student' ? __('Deadlines') : __('Pending Grades') }}</h3>
                    <a href="{{ route($role === 'student' ? 'lms.assignments.mine' : 'lms.grading.queue') }}" class="scm-btn-ghost mt-4">{{ $role === 'student' ? __('Assignments') : __('Grading Queue') }}</a>
                </div>
            </div>
        </section>
    </div>
@endsection
