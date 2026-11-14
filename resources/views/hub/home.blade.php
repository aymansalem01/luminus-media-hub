@extends('layouts.academy')

@section('content')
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

    {{-- The three main sections --}}
    <section class="mx-auto -mt-10 max-w-7xl px-4 pb-16 sm:px-6 lg:px-8" aria-label="{{ __('Sections') }}">
        <div class="grid gap-6 md:grid-cols-3">
            @foreach ([
                ['route' => 'lms.home', 'eyebrow' => __('For school students and staff'), 'title' => __('School LMS'), 'text' => __('Your courses, assignments, grades and class sessions. Accounts are created by the school.'), 'cta' => __('Go to the LMS')],
                ['route' => 'academy.home', 'eyebrow' => __('Open to everyone'), 'title' => __('Short Courses'), 'text' => __('Focused, practical courses in film, animation, games, audio, design and AI.'), 'cta' => __('Browse short courses')],
                ['route' => 'tools.index', 'eyebrow' => __('For students, staff and buyers'), 'title' => __('Tools'), 'text' => __('ATHEER and the Film Simulation — for our students, and available to buy.'), 'cta' => __('Open the tools')],
            ] as $card)
                <a href="{{ route($card['route']) }}" class="group flex flex-col rounded-[28px] bg-paper-50 p-8 ring-1 ring-paper-200 transition hover:ring-signal dark:bg-ink-800 dark:ring-ink-700">
                    <p class="scm-label text-signal">{{ $card['eyebrow'] }}</p>
                    <h2 class="mt-3 font-display text-3xl font-bold">{{ $card['title'] }}</h2>
                    <p class="mt-3 flex-1 leading-relaxed text-dust">{{ $card['text'] }}</p>
                    <span class="mt-8 inline-flex items-center gap-2 font-medium group-hover:text-signal">
                        {{ $card['cta'] }}
                        <svg class="size-4 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </span>
                </a>
            @endforeach
        </div>
    </section>
@endsection
