@extends('layouts.academy')

@php
    $doors = [
        ['route' => 'lms.home', 'eyebrow' => __('For school students and staff'), 'title' => __('School LMS'), 'text' => __('Your courses, assignments, grades and class sessions. Accounts are created by the school.'), 'cta' => __('Go to the LMS')],
        ['route' => 'academy.home', 'eyebrow' => __('Open to everyone'), 'title' => __('Short Courses'), 'text' => __('Focused, practical courses in film, animation, games, audio, design and AI.'), 'cta' => __('Browse short courses')],
        ['route' => 'tools.index', 'eyebrow' => __('For students, staff and buyers'), 'title' => __('Tools'), 'text' => __('ATHEER and the Film Simulation — for our students, and available to buy.'), 'cta' => __('Open the tools')],
    ];
    $arrow = '<svg class="size-4 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
@endphp

@section('content')
    @can('manage-site')
        @if ($isSample)
            <div class="bg-signal px-4 py-2 text-center text-sm text-white">
                {{ __('This page shows sample content.') }}
                <a href="{{ route('admin.landing.edit') }}" class="font-semibold underline">{{ __('Edit home page content') }}</a>
            </div>
        @endif
    @endcan

    {{-- Hero --}}
    <section class="relative overflow-hidden bg-ink text-paper">
        <div class="pointer-events-none absolute -top-40 end-[-10%] size-[640px] rounded-full bg-signal/20 blur-[140px]" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-7xl px-4 pb-20 pt-16 sm:px-6 lg:px-8 lg:pb-28 lg:pt-24">
            <p class="scm-label flex items-center gap-2 text-dust-light">
                <span class="size-2 animate-tally rounded-full bg-signal" aria-hidden="true"></span>
                {{ $c['hero']['eyebrow'] }}
            </p>
            <h1 class="mt-6 max-w-4xl font-display text-5xl font-bold leading-[1.15] tracking-tight sm:text-6xl lg:text-7xl">
                {{ $c['hero']['title'] }}
                <span class="text-signal">{{ $c['hero']['title_accent'] }}</span>
            </h1>
            <p class="mt-6 max-w-2xl text-lg leading-relaxed text-dust-light">{{ $c['hero']['text'] }}</p>
        </div>
    </section>

    {{-- The three main sections --}}
    <section class="mx-auto -mt-12 max-w-7xl px-4 sm:px-6 lg:px-8" aria-label="{{ __('Sections') }}">
        <div class="grid gap-6 md:grid-cols-3">
            @foreach ($doors as $door)
                <a href="{{ route($door['route']) }}" class="group flex flex-col rounded-[28px] bg-paper-50 p-8 shadow-xl ring-1 ring-paper-200 transition hover:ring-signal dark:bg-ink-800 dark:ring-ink-700">
                    <p class="scm-label text-signal">{{ $door['eyebrow'] }}</p>
                    <h2 class="mt-3 font-display text-3xl font-bold">{{ $door['title'] }}</h2>
                    <p class="mt-3 flex-1 leading-relaxed text-dust">{{ $door['text'] }}</p>
                    <span class="mt-8 inline-flex items-center gap-2 font-medium group-hover:text-signal">{{ $door['cta'] }} {!! $arrow !!}</span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Stats --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <dl class="grid grid-cols-2 gap-8 border-y border-paper-200 py-10 dark:border-ink-700 lg:grid-cols-4">
            @foreach ($c['stats']['items'] as $stat)
                <div>
                    <dd class="font-display text-4xl font-bold sm:text-5xl" dir="ltr">{{ $stat['value'] }}</dd>
                    <dt class="mt-2 text-sm text-dust">{{ $stat['label'] }}</dt>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- Programs --}}
    <section class="mx-auto max-w-7xl px-4 pb-20 sm:px-6 lg:px-8">
        <p class="scm-label text-signal">{{ $c['programs']['eyebrow'] }}</p>
        <div class="mt-3 grid gap-6 lg:grid-cols-2">
            <h2 class="font-display text-4xl font-bold leading-tight">{{ $c['programs']['title'] }}</h2>
            <p class="self-end leading-relaxed text-dust">{{ $c['programs']['text'] }}</p>
        </div>
        <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($c['programs']['items'] as $index => $program)
                <article class="rounded-3xl bg-paper-50 p-7 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <p class="scm-label text-dust" dir="ltr">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</p>
                    <h3 class="mt-3 font-display text-xl font-semibold">{{ $program['name'] }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-dust">{{ $program['desc'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Faculty --}}
    <section class="bg-ink text-paper">
        <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
            <p class="scm-label text-signal">{{ $c['faculty']['eyebrow'] }}</p>
            <div class="mt-3 grid gap-6 lg:grid-cols-2">
                <h2 class="font-display text-4xl font-bold leading-tight">{{ $c['faculty']['title'] }}</h2>
                <p class="self-end leading-relaxed text-dust-light">{{ $c['faculty']['text'] }}</p>
            </div>
            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($c['faculty']['items'] as $index => $person)
                    <article>
                        <div class="aspect-[4/5] overflow-hidden rounded-3xl bg-ink-800 ring-1 ring-white/10">
                            @if ($image = $images['faculty.items.'.$index] ?? null)
                                <img src="{{ $image }}" alt="{{ $person['name'] }}" class="size-full object-cover" loading="lazy">
                            @else
                                <div class="flex size-full items-center justify-center bg-[radial-gradient(ellipse_at_30%_20%,rgba(255,75,43,0.25),transparent_60%)] font-display text-5xl font-bold text-paper/30">{{ mb_substr($person['name'], 0, 1) }}</div>
                            @endif
                        </div>
                        <h3 class="mt-4 font-display text-lg font-semibold">{{ $person['name'] }}</h3>
                        <p class="text-sm text-signal">{{ $person['role'] }}</p>
                        <p class="mt-2 text-sm leading-relaxed text-dust-light">{{ $person['bio'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Student work --}}
    <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
        <p class="scm-label text-signal">{{ $c['work']['eyebrow'] }}</p>
        <div class="mt-3 grid gap-6 lg:grid-cols-2">
            <h2 class="font-display text-4xl font-bold leading-tight">{{ $c['work']['title'] }}</h2>
            <p class="self-end leading-relaxed text-dust">{{ $c['work']['text'] }}</p>
        </div>
        <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($c['work']['items'] as $index => $work)
                <article>
                    <div class="scm-frame aspect-video overflow-hidden rounded-2xl bg-ink ring-1 ring-ink-700">
                        @if ($image = $images['work.items.'.$index] ?? null)
                            <img src="{{ $image }}" alt="{{ $work['title'] }}" class="size-full object-cover" loading="lazy">
                        @else
                            <div class="size-full bg-[radial-gradient(ellipse_at_70%_80%,rgba(255,75,43,0.3),transparent_60%)]"></div>
                        @endif
                    </div>
                    <h3 class="mt-3 font-display font-semibold">{{ $work['title'] }}</h3>
                    <p class="text-sm text-dust">{{ $work['by'] }} · {{ $work['kind'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Alumni quote --}}
    <section class="bg-paper-50 dark:bg-ink-900">
        <figure class="mx-auto grid max-w-5xl items-center gap-10 px-4 py-20 sm:px-6 md:grid-cols-[200px_1fr] lg:px-8">
            <div class="aspect-square overflow-hidden rounded-full bg-ink ring-1 ring-ink-700">
                @if ($image = $images['quote'] ?? null)
                    <img src="{{ $image }}" alt="{{ $c['quote']['name'] }}" class="size-full object-cover" loading="lazy">
                @else
                    <div class="flex size-full items-center justify-center font-display text-6xl font-bold text-paper/30">{{ mb_substr($c['quote']['name'], 0, 1) }}</div>
                @endif
            </div>
            <div>
                <p class="scm-label text-signal">{{ $c['quote']['eyebrow'] }}</p>
                <blockquote class="mt-4 font-display text-2xl font-medium leading-relaxed">“{{ $c['quote']['text'] }}”</blockquote>
                <figcaption class="mt-5 text-sm text-dust"><span class="font-semibold text-ink dark:text-paper">{{ $c['quote']['name'] }}</span> · {{ $c['quote']['role'] }}</figcaption>
            </div>
        </figure>
    </section>

    {{-- FAQ --}}
    <section class="mx-auto max-w-4xl px-4 py-20 sm:px-6 lg:px-8">
        <p class="scm-label text-signal">{{ $c['faq']['eyebrow'] }}</p>
        <h2 class="mt-3 font-display text-4xl font-bold leading-tight">{{ $c['faq']['title'] }}</h2>
        <div class="mt-8 divide-y divide-paper-200 border-y border-paper-200 dark:divide-ink-700 dark:border-ink-700">
            @foreach ($c['faq']['items'] as $item)
                <details class="group py-5">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-display text-lg font-medium">
                        {{ $item['q'] }}
                        <span class="text-signal transition group-open:rotate-45" aria-hidden="true">+</span>
                    </summary>
                    <p class="mt-3 leading-relaxed text-dust">{{ $item['a'] }}</p>
                </details>
            @endforeach
        </div>
    </section>

    {{-- Call to action --}}
    <section class="bg-signal text-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-6 px-4 py-14 sm:px-6 lg:px-8">
            <div>
                <h2 class="font-display text-3xl font-bold">{{ $c['cta']['title'] }}</h2>
                <p class="mt-2 text-white/85">{{ $c['cta']['text'] }}</p>
            </div>
            <a href="{{ route('academy.catalog') }}" class="inline-flex items-center gap-2 rounded-full bg-ink px-7 py-3 font-medium text-paper transition hover:bg-ink-800">{{ $c['cta']['button'] }} {!! $arrow !!}</a>
        </div>
    </section>
@endsection
