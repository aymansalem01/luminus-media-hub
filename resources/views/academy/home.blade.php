@extends('layouts.academy')

@section('content')
    {{-- Hero ------------------------------------------------------------- --}}
    <section class="relative overflow-hidden bg-ink text-paper">
        <div class="pointer-events-none absolute -top-40 end-[-10%] size-[640px] rounded-full bg-signal/20 blur-[140px]" aria-hidden="true"></div>

        <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-4 pb-20 pt-16 sm:px-6 lg:grid-cols-[1.05fr_1fr] lg:px-8 lg:pb-28 lg:pt-24">
            <div>
                <p class="scm-label flex items-center gap-2 text-dust-light">
                    <span class="size-2 animate-tally rounded-full bg-signal" aria-hidden="true"></span>
                    {{ __('School of Creative Media · Short Courses') }}
                </p>

                <h1 class="mt-6 font-display text-5xl font-bold leading-[1.15] tracking-tight sm:text-6xl lg:text-7xl">
                    {{ __('Learn the craft.') }}<br>
                    <span class="text-signal">{{ __('Make the work.') }}</span>
                </h1>

                <p class="mt-6 max-w-xl text-lg leading-relaxed text-dust-light">
                    {{ __('Focused, practical short courses in film, animation, games, audio, design and AI — taught by the people who make it.') }}
                </p>

                <div class="mt-9 flex flex-wrap items-center gap-3">
                    <a href="{{ route('academy.catalog') }}" class="scm-btn-primary !px-7 !py-3 text-base">
                        {{ __('Browse courses') }}
                        <svg class="size-4 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                    @auth
                        <a href="{{ route('academy.learn.dashboard') }}" class="scm-btn-ghost !px-7 !py-3 text-base">{{ __('My learning') }}</a>
                    @else
                        @if (Route::has('register'))<a href="{{ route('register') }}" class="scm-btn-ghost !px-7 !py-3 text-base">{{ __('Create account') }}</a>@endif
                    @endauth
                </div>

                <dl class="mt-14 grid max-w-md grid-cols-3 gap-6 border-t border-white/10 pt-6">
                    <div>
                        <dt class="scm-label text-dust">{{ __('Courses') }}</dt>
                        <dd class="mt-1 font-display text-3xl font-semibold" dir="ltr">{{ str_pad((string) $publishedCount, 2, '0', STR_PAD_LEFT) }}</dd>
                    </div>
                    <div>
                        <dt class="scm-label text-dust">{{ __('Disciplines') }}</dt>
                        <dd class="mt-1 font-display text-3xl font-semibold" dir="ltr">{{ str_pad((string) count($categories), 2, '0', STR_PAD_LEFT) }}</dd>
                    </div>
                    <div>
                        <dt class="scm-label text-dust">{{ __('Formats') }}</dt>
                        <dd class="mt-1 font-display text-3xl font-semibold" dir="ltr">03</dd>
                    </div>
                </dl>
            </div>

            {{-- Viewfinder --}}
            <div class="relative pb-8 lg:pb-0" aria-hidden="true">
                <div class="scm-frame relative aspect-[4/3] overflow-hidden rounded-[28px] bg-ink-800 text-paper/70 ring-1 ring-white/10" dir="ltr">
                    <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_30%_20%,rgba(255,75,43,0.28),transparent_55%),radial-gradient(ellipse_at_80%_90%,rgba(245,242,236,0.08),transparent_50%)]"></div>
                    <div class="absolute inset-0 opacity-[0.06] [background-image:repeating-linear-gradient(0deg,#fff_0_1px,transparent_1px_3px)]"></div>

                    {{-- Rule of thirds --}}
                    <div class="absolute inset-0">
                        <div class="absolute inset-y-0 start-1/3 w-px bg-white/10"></div>
                        <div class="absolute inset-y-0 start-2/3 w-px bg-white/10"></div>
                        <div class="absolute inset-x-0 top-1/3 h-px bg-white/10"></div>
                        <div class="absolute inset-x-0 top-2/3 h-px bg-white/10"></div>
                    </div>

                    {{-- Focus reticle --}}
                    <div class="absolute start-1/2 top-1/2 size-24 -translate-x-1/2 -translate-y-1/2">
                        <span class="absolute start-0 top-0 h-4 w-4 border-s-2 border-t-2 border-paper/80"></span>
                        <span class="absolute end-0 top-0 h-4 w-4 border-e-2 border-t-2 border-paper/80"></span>
                        <span class="absolute bottom-0 start-0 h-4 w-4 border-b-2 border-s-2 border-paper/80"></span>
                        <span class="absolute bottom-0 end-0 h-4 w-4 border-b-2 border-e-2 border-paper/80"></span>
                        <span class="absolute start-1/2 top-1/2 size-1.5 -translate-x-1/2 -translate-y-1/2 rounded-full bg-signal"></span>
                    </div>

                    {{-- HUD --}}
                    <div class="absolute inset-x-6 top-5 flex items-center justify-between font-mono text-[11px] tracking-widest">
                        <span class="flex items-center gap-2 text-paper"><span class="size-2 animate-tally rounded-full bg-signal"></span>REC</span>
                        <span>00:24:12:08</span>
                    </div>
                    <div class="absolute inset-x-6 bottom-5 flex items-center justify-between font-mono text-[11px] tracking-widest">
                        <span>ISO 800</span>
                        <span>24 FPS</span>
                        <span>f/2.8</span>
                        <span>1/48</span>
                        <span class="flex items-end gap-0.5">
                            @foreach ([3, 5, 4, 7, 6, 8, 5] as $level)
                                <span class="w-1 rounded-sm {{ $level > 6 ? 'bg-signal' : 'bg-paper/60' }}" style="height: {{ $level * 2 }}px"></span>
                            @endforeach
                        </span>
                    </div>
                </div>

                <div class="absolute -bottom-12 start-6 flex items-center gap-3 rounded-2xl bg-paper px-4 py-3 text-ink shadow-2xl shadow-black/40" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
                    <span class="flex size-9 items-center justify-center rounded-full bg-ink text-paper">
                        <svg class="size-4" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                    </span>
                    <span class="text-sm leading-tight">
                        <span class="block font-semibold">{{ __('Studio-led') }}</span>
                        <span class="text-dust">{{ __('Real tools. Real briefs.') }}</span>
                    </span>
                </div>
            </div>
        </div>
    </section>

    {{-- Disciplines -------------------------------------------------------- --}}
    <section class="border-b border-paper-200 bg-paper dark:border-ink-700 dark:bg-ink-900" aria-labelledby="disciplines-heading">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 id="disciplines-heading" class="sr-only">{{ __('Disciplines') }}</h2>
            <ul class="grid grid-cols-2 divide-paper-200 sm:grid-cols-3 lg:grid-cols-6 lg:divide-x dark:divide-ink-700 rtl:lg:divide-x-reverse">
                @foreach ($categories as $key => $label)
                    <li>
                        <a href="{{ route('academy.catalog', ['category' => $key]) }}" class="group flex h-full flex-col gap-3 px-2 py-7 transition hover:bg-paper-50 sm:px-5 dark:hover:bg-ink-800">
                            <span class="scm-label text-dust group-hover:text-signal" dir="ltr">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="font-display text-lg font-semibold">{{ __($label) }}</span>
                            <span class="text-xs text-dust">
                                {{ trans_choice(':count course|:count courses', $countsByCategory[$key] ?? 0, ['count' => $countsByCategory[$key] ?? 0]) }}
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Featured courses --------------------------------------------------- --}}
    <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-28" aria-labelledby="featured-heading">
        <div class="flex flex-wrap items-end justify-between gap-6">
            <div>
                <p class="scm-label text-signal">{{ __('Now enrolling') }}</p>
                <h2 id="featured-heading" class="mt-3 font-display text-3xl font-bold tracking-tight sm:text-4xl">{{ __('Latest courses') }}</h2>
            </div>
            <a href="{{ route('academy.catalog') }}" class="scm-btn-ghost">
                {{ __('View all courses') }}
                <svg class="size-4 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
        </div>

        @if ($featuredCourses->isNotEmpty())
            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($featuredCourses as $course)
                    <x-academy.course-card :course="$course" />
                @endforeach
            </div>
        @else
            <div class="scm-frame mt-10 rounded-3xl bg-paper-50 px-8 py-16 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                <p class="scm-label">{{ __('Standby') }}</p>
                <p class="mt-3 font-display text-xl font-semibold text-ink dark:text-paper">{{ __('The first courses are being prepared.') }}</p>
                <p class="mt-2 text-sm">{{ __('Create an account now and you will be ready when enrollment opens.') }}</p>
            </div>
        @endif
    </section>

    {{-- Formats -------------------------------------------------------------- --}}
    <section class="bg-ink text-paper" aria-labelledby="formats-heading">
        <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
            <div class="max-w-2xl">
                <p class="scm-label text-dust">{{ __('How you learn') }}</p>
                <h2 id="formats-heading" class="mt-3 font-display text-3xl font-bold tracking-tight sm:text-4xl">{{ __('Three ways into the studio') }}</h2>
            </div>

            <div class="mt-12 grid gap-px overflow-hidden rounded-3xl bg-white/10 md:grid-cols-3">
                @php
                    $formatCards = [
                        ['key' => 'recorded', 'title' => 'Recorded', 'body' => 'Learn at your own pace. Every lesson stays open, and your progress is saved as you go.', 'icon' => 'M8 5v14l11-7z'],
                        ['key' => 'live', 'title' => 'Live', 'body' => 'Scheduled sessions with an instructor and a cohort — critique, questions and feedback in real time.', 'icon' => 'M12 8a4 4 0 100 8 4 4 0 000-8z'],
                        ['key' => 'private', 'title' => 'Private', 'body' => 'One-to-one training shaped around your project, your level and your timeline.', 'icon' => 'M12 12a4 4 0 100-8 4 4 0 000 8zm-7 8a7 7 0 0114 0'],
                    ];
                @endphp
                @foreach ($formatCards as $card)
                    <div class="flex flex-col bg-ink-900 p-8 lg:p-10">
                        <div class="flex items-center justify-between">
                            <span @class(['flex size-12 items-center justify-center rounded-2xl', 'bg-signal text-white' => $card['key'] === 'live', 'bg-ink-700 text-paper' => $card['key'] !== 'live'])>
                                <svg class="size-5" viewBox="0 0 24 24" fill="{{ $card['key'] === 'private' ? 'none' : 'currentColor' }}" stroke="currentColor" stroke-width="{{ $card['key'] === 'private' ? '2' : '0' }}" aria-hidden="true"><path d="{{ $card['icon'] }}"/></svg>
                            </span>
                            <span class="scm-label text-dust" dir="ltr">0{{ $loop->iteration }}</span>
                        </div>
                        <h3 class="mt-8 font-display text-2xl font-semibold">{{ __($card['title']) }}</h3>
                        <p class="mt-3 leading-relaxed text-dust-light">{{ __($card['body']) }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- How it works --------------------------------------------------------- --}}
    <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-28" aria-labelledby="steps-heading">
        <div class="grid gap-12 lg:grid-cols-[1fr_1.4fr]">
            <div>
                <p class="scm-label text-signal">{{ __('Getting started') }}</p>
                <h2 id="steps-heading" class="mt-3 font-display text-3xl font-bold tracking-tight sm:text-4xl">{{ __('From first frame to final cut') }}</h2>
                <p class="mt-4 max-w-md leading-relaxed text-dust">{{ __('Every course follows the same simple path, so you can focus on the work.') }}</p>
            </div>

            <ol class="grid gap-4">
                @foreach ([
                    ['Create your account', 'Sign up with your email and confirm it. It takes a minute.'],
                    ['Get access to a course', 'Choose a course and the school team will open it on your account.'],
                    ['Learn and track progress', 'Work through lessons, download resources, and mark each one complete as you go.'],
                ] as [$title, $body])
                    <li class="flex gap-6 rounded-3xl bg-paper-50 p-6 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                        <span class="font-display text-4xl font-bold leading-none text-signal" dir="ltr">{{ $loop->iteration }}</span>
                        <div>
                            <h3 class="font-display text-lg font-semibold">{{ __($title) }}</h3>
                            <p class="mt-1 leading-relaxed text-dust">{{ __($body) }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Closing CTA ---------------------------------------------------------- --}}
    <section class="px-4 pb-20 sm:px-6 lg:px-8 lg:pb-28">
        <div class="relative mx-auto max-w-7xl overflow-hidden rounded-[32px] bg-signal px-8 py-14 text-white sm:px-14 lg:py-20">
            <div class="pointer-events-none absolute -bottom-24 end-0 size-96 rounded-full bg-white/15 blur-3xl" aria-hidden="true"></div>
            <div class="relative flex flex-col items-start justify-between gap-8 lg:flex-row lg:items-center">
                <div>
                    <p class="scm-label text-white/75">{{ __('Action') }}</p>
                    <h2 class="mt-3 max-w-2xl font-display text-3xl font-bold leading-tight tracking-tight sm:text-5xl">{{ __('Your next project starts with one course.') }}</h2>
                </div>
                <a href="{{ route('academy.catalog') }}" class="scm-btn !bg-ink !px-8 !py-4 text-base !text-paper hover:!bg-ink-800">
                    {{ __('Browse courses') }}
                    <svg class="size-4 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </div>
        </div>
    </section>
@endsection
