@extends('layouts.academy')

@section('content')
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-ink text-paper">
        <div class="pointer-events-none absolute -top-40 end-[-10%] size-[640px] rounded-full bg-signal/20 blur-[140px]" aria-hidden="true"></div>

        <div class="relative mx-auto max-w-7xl px-4 pb-16 pt-16 sm:px-6 lg:px-8 lg:pb-24 lg:pt-24">
            <p class="scm-label flex items-center gap-2 text-dust-light">
                <span class="size-2 animate-tally rounded-full bg-signal" aria-hidden="true"></span>
                {{ __('Luminus Creative Media Hub') }}
            </p>

            <h1 class="mt-6 max-w-4xl font-display text-5xl font-bold leading-[1.15] tracking-tight sm:text-6xl">
                {{ __('One home for learning') }}
                <span class="text-signal">{{ __('and making.') }}</span>
            </h1>

            <p class="mt-6 max-w-2xl text-lg leading-relaxed text-dust-light">
                {{ __('The school LMS for our students and staff, and short courses open to everyone — with the tools to put it into practice.') }}
            </p>
        </div>
    </section>

    {{-- The two main sections --}}
    <section class="mx-auto -mt-10 max-w-7xl px-4 sm:px-6 lg:px-8" aria-label="{{ __('Sections') }}">
        <div class="grid gap-6 md:grid-cols-2">
            <a href="{{ route('lms.home') }}" class="group relative overflow-hidden rounded-[28px] bg-paper-50 p-8 ring-1 ring-paper-200 transition hover:ring-signal dark:bg-ink-800 dark:ring-ink-700 sm:p-10">
                <p class="scm-label text-signal">{{ __('For school students and staff') }}</p>
                <h2 class="mt-3 font-display text-3xl font-bold">{{ __('School LMS') }}</h2>
                <p class="mt-3 max-w-md leading-relaxed text-dust">{{ __('Your courses, assignments, grades and class sessions. Accounts are created by the school.') }}</p>
                <span class="mt-8 inline-flex items-center gap-2 font-medium group-hover:text-signal">
                    {{ __('Go to the LMS') }}
                    <svg class="size-4 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </span>
            </a>

            <a href="{{ route('academy.home') }}" class="group relative overflow-hidden rounded-[28px] bg-ink p-8 text-paper ring-1 ring-ink-700 transition hover:ring-signal sm:p-10">
                <p class="scm-label text-signal">{{ __('Open to everyone') }}</p>
                <h2 class="mt-3 font-display text-3xl font-bold">{{ __('Short Courses') }}</h2>
                <p class="mt-3 max-w-md leading-relaxed text-dust-light">{{ __('Focused, practical courses in film, animation, games, audio, design and AI.') }}</p>
                <span class="mt-8 inline-flex items-center gap-2 font-medium group-hover:text-signal">
                    {{ __('Browse short courses') }}
                    <svg class="size-4 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </span>
            </a>
        </div>

        {{-- Tools: a quieter level below the two sections --}}
        <div class="mt-10 flex flex-wrap items-center justify-between gap-4 border-t border-paper-200 py-8 dark:border-ink-700">
            <div>
                <p class="scm-label text-dust">{{ __('Tools') }}</p>
                <p class="mt-1 text-sm text-dust">{{ __('ATHEER and the Film Simulation — for our students, and available to buy.') }}</p>
            </div>
            @auth
                <a href="{{ route('dashboard') }}" class="scm-btn-ghost">{{ __('My dashboard') }}</a>
            @else
                <a href="{{ route('login') }}" class="scm-btn-ghost">{{ __('Sign in') }}</a>
            @endauth
        </div>
    </section>
@endsection
