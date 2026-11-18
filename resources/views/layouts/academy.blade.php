@php
    $locale = app()->getLocale();
    $isArabic = $locale === 'ar';
    $section = match (true) {
        request()->routeIs('academy.*') => __('Short Courses'),
        request()->routeIs('lms.*') => __('School LMS'),
        request()->routeIs('tools.*') => __('Tools'),
        request()->routeIs('admin.*') => __('Administration'),
        default => null,
    };
@endphp
<!doctype html>
<html lang="{{ $locale }}" dir="{{ $isArabic ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('description', __('The school LMS and short courses in film, animation, games, audio, design and AI.'))">
    <title>@hasSection('title')@yield('title') · @endif{{ __('Luminus Creative Media Hub') }}</title>

    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500&family=IBM+Plex+Sans+Arabic:wght@400;500;600&family=Readex+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fluxAppearance
</head>
<body class="min-h-screen bg-paper font-body text-ink antialiased dark:bg-ink dark:text-paper @yield('bodyClass')">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:start-3 focus:z-50 focus:rounded-full focus:bg-signal focus:px-4 focus:py-2 focus:text-white">
        {{ __('Skip to content') }}
    </a>

    <header class="sticky top-0 z-40 border-b border-white/10 bg-ink/95 text-paper backdrop-blur">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-6 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="group flex items-center gap-3" aria-label="{{ __('Hub home') }}">
                <span class="flex items-center gap-1.5 font-display text-xl font-bold tracking-tight" dir="ltr">
                    LUMINUS<span class="size-2 rounded-full bg-signal group-hover:animate-tally" aria-hidden="true"></span>
                </span>
                <span class="hidden border-s border-white/15 ps-3 text-xs leading-tight text-dust-light sm:block">
                    {{ __('Creative Media Hub') }}
                    @if ($section)
                        <br><span class="text-paper/80">{{ $section }}</span>
                    @endif
                </span>
            </a>

            <nav class="hidden items-center gap-1 text-sm md:flex" aria-label="{{ __('Main') }}">
                <a href="{{ route('lms.home') }}" @class(['rounded-full px-4 py-2 transition hover:bg-white/10', 'bg-white/10' => request()->routeIs('lms.*')])>{{ __('School LMS') }}</a>
                <a href="{{ route('academy.home') }}" @class(['rounded-full px-4 py-2 transition hover:bg-white/10', 'bg-white/10' => request()->routeIs('academy.*')])>{{ __('Short Courses') }}</a>
                <a href="{{ route('tools.index') }}" @class(['rounded-full px-4 py-2 transition hover:bg-white/10', 'bg-white/10' => request()->routeIs('tools.*')])>{{ __('Tools') }}</a>
                @auth
                    @can('manage-users')
                        <a href="{{ route('admin.users.index') }}" @class(['rounded-full px-4 py-2 transition hover:bg-white/10', 'bg-white/10' => request()->routeIs('admin.users.*')])>{{ __('Accounts') }}</a>
                        <a href="{{ route('admin.landing.edit') }}" @class(['rounded-full px-4 py-2 transition hover:bg-white/10', 'bg-white/10' => request()->routeIs('admin.landing.*')])>{{ __('Home page') }}</a>
                    @endcan
                @endauth
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ route('locale.switch', $isArabic ? 'en' : 'ar') }}"
                   class="rounded-full px-3 py-2 text-sm text-dust-light transition hover:bg-white/10 hover:text-paper"
                   lang="{{ $isArabic ? 'en' : 'ar' }}"
                   hreflang="{{ $isArabic ? 'en' : 'ar' }}">
                    {{ $isArabic ? 'English' : 'العربية' }}
                </a>

                <x-hub.theme-toggle />
                @auth
                    <x-hub.notification-bell />
                    <a href="{{ route('profile.edit') }}" class="hidden size-9 items-center justify-center rounded-full bg-ink-700 text-xs font-semibold sm:flex" title="{{ auth()->user()->name }}">
                        {{ auth()->user()->initials() }}
                    </a>
                @else
                    <a href="{{ route('login') }}" class="scm-btn-light hidden !py-2 sm:inline-flex">{{ __('Sign in') }}</a>
                @endauth

                <details class="relative md:hidden">
                    <summary class="flex size-10 cursor-pointer list-none items-center justify-center rounded-full hover:bg-white/10" aria-label="{{ __('Menu') }}">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    </summary>
                    <div class="absolute end-0 mt-2 w-56 rounded-2xl border border-white/10 bg-ink-800 p-2 text-sm shadow-2xl">
                        <a href="{{ route('lms.home') }}" class="block rounded-xl px-4 py-3 hover:bg-white/10">{{ __('School LMS') }}</a>
                        <a href="{{ route('academy.home') }}" class="block rounded-xl px-4 py-3 hover:bg-white/10">{{ __('Short Courses') }}</a>
                        <a href="{{ route('tools.index') }}" class="block rounded-xl px-4 py-3 hover:bg-white/10">{{ __('Tools') }}</a>
                        @auth
                            @can('manage-users')
                                <a href="{{ route('admin.users.index') }}" class="block rounded-xl px-4 py-3 hover:bg-white/10">{{ __('Accounts') }}</a>
                            @endcan
                            <a href="{{ route('profile.edit') }}" class="block rounded-xl px-4 py-3 hover:bg-white/10">{{ __('Account') }}</a>
                        @else
                            <a href="{{ route('login') }}" class="block rounded-xl px-4 py-3 hover:bg-white/10">{{ __('Sign in') }}</a>
                            @if (Route::has('register'))<a href="{{ route('register') }}" class="block rounded-xl px-4 py-3 hover:bg-white/10">{{ __('Create account') }}</a>@endif
                        @endauth
                    </div>
                </details>
            </div>
        </div>
    </header>

    @if (request()->routeIs('academy.*'))
        {{-- Short Courses section menu --}}
        <nav class="border-b border-paper-200 bg-paper-50 text-sm dark:border-ink-700 dark:bg-ink-900" aria-label="{{ __('Short Courses') }}">
            <div class="mx-auto flex max-w-7xl gap-1 overflow-x-auto px-4 py-2 sm:px-6 lg:px-8">
                <a href="{{ route('academy.catalog') }}" @class(['whitespace-nowrap rounded-full px-4 py-1.5 transition hover:bg-paper-200 dark:hover:bg-ink-700', 'bg-paper-200 dark:bg-ink-700' => request()->routeIs('academy.catalog', 'academy.course')])>{{ __('All courses') }}</a>
                @auth
                    <a href="{{ route('academy.learn.dashboard') }}" @class(['whitespace-nowrap rounded-full px-4 py-1.5 transition hover:bg-paper-200 dark:hover:bg-ink-700', 'bg-paper-200 dark:bg-ink-700' => request()->routeIs('academy.learn.*')])>{{ __('My learning') }}</a>
                    @can('viewAny', \App\Models\Course::class)
                        <a href="{{ route('academy.manage.index') }}" @class(['whitespace-nowrap rounded-full px-4 py-1.5 transition hover:bg-paper-200 dark:hover:bg-ink-700', 'bg-paper-200 dark:bg-ink-700' => request()->routeIs('academy.manage.*')])>{{ __('Manage') }}</a>
                    @endcan
                @endauth
            </div>
        </nav>
    @endif

    @if (session('success') || session('error'))
        <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8" role="status">
            <div @class([
                'flex items-center gap-3 rounded-2xl px-5 py-3 text-sm',
                'bg-ink text-paper dark:bg-paper dark:text-ink' => session('success'),
                'bg-signal-soft text-signal-600' => session('error'),
            ])>
                <span @class(['size-2 shrink-0 rounded-full', 'bg-emerald-400' => session('success'), 'bg-signal' => session('error')]) aria-hidden="true"></span>
                {{ session('success') ?? session('error') }}
            </div>
        </div>
    @endif

    <main id="main">
        @yield('content')
    </main>

    @unless (View::hasSection('hideFooter'))
        <footer class="border-t border-white/10 bg-ink text-paper">
            <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-[1.5fr_1fr_1fr] lg:px-8">
                <div>
                    <div class="flex items-center gap-1.5 font-display text-2xl font-bold" dir="ltr">
                        LUMINUS<span class="size-2 rounded-full bg-signal" aria-hidden="true"></span>
                    </div>
                    <p class="mt-3 max-w-sm text-sm leading-relaxed text-dust-light">
                        {{ __('The school LMS, short courses, and tools for film, animation, games, audio, design and AI.') }}
                    </p>
                </div>
                <div>
                    <p class="scm-label text-dust">{{ __('Learn') }}</p>
                    <ul class="mt-4 space-y-2 text-sm">
                        <li><a href="{{ route('academy.catalog') }}" class="text-paper/80 hover:text-paper">{{ __('All courses') }}</a></li>
                        @auth
                            <li><a href="{{ route('academy.learn.dashboard') }}" class="text-paper/80 hover:text-paper">{{ __('My learning') }}</a></li>
                        @else
                            @if (Route::has('register'))<li><a href="{{ route('register') }}" class="text-paper/80 hover:text-paper">{{ __('Create account') }}</a></li>@endif
                        @endauth
                    </ul>
                </div>
                <div>
                    <p class="scm-label text-dust">{{ __('Language') }}</p>
                    <ul class="mt-4 space-y-2 text-sm">
                        <li><a href="{{ route('locale.switch', 'ar') }}" lang="ar" class="text-paper/80 hover:text-paper">العربية</a></li>
                        <li><a href="{{ route('locale.switch', 'en') }}" lang="en" class="text-paper/80 hover:text-paper">English</a></li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-white/10">
                <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-5 text-xs text-dust sm:px-6 lg:px-8">
                    <span>© {{ now()->year }} {{ __('Luminus Creative Media Hub') }}</span>
                    <span class="scm-label" dir="ltr">REC ● {{ now()->format('H:i') }}</span>
                </div>
            </div>
        </footer>
    @endunless

    @stack('scripts')
</body>
</html>
