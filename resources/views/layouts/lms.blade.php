@php
    use App\Models\Lms\Course;
    use App\Models\Lms\LiveSession;

    $locale = app()->getLocale();
    $isArabic = $locale === 'ar';
    $user = auth()->user();
    $role = \App\Support\LmsViewMode::role($user);
    $viewMode = \App\Support\LmsViewMode::current($user);
    $canSwitch = \App\Support\LmsViewMode::available($user);

    // [route name or null when the page is not built yet, label, icon path, active pattern]
    $icons = [
        'dashboard' => 'M3 3h7v9H3zM14 3h7v5h-7zM14 12h7v9h-7zM3 16h7v5H3z',
        'courses' => 'M4 5a2 2 0 012-2h13v16H6a2 2 0 00-2 2zM4 19V5M8 7h7',
        'tasks' => 'M9 4h6l1 2h3v15H5V6h3zM9 12l2 2 4-4',
        'live' => 'M15 10l5-3v10l-5-3zM3 6h12v12H3z',
        'people' => 'M16 19v-1a4 4 0 00-4-4H7a4 4 0 00-4 4v1M9.5 10a3.5 3.5 0 100-7 3.5 3.5 0 000 7zM21 19v-1a4 4 0 00-3-3.9M15 3.1a3.5 3.5 0 010 6.8',
        'work' => 'M3 7h18v13H3zM8 7V4h8v3',
        'chart' => 'M4 20V10M10 20V4M16 20v-7M22 20H2',
        'calendar' => 'M4 6h16v15H4zM4 10h16M8 3v4M16 3v4',
        'page' => 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7',
        'bell' => 'M6 9a6 6 0 1112 0c0 6 2 7 2 7H4s2-1 2-7M10 20a2 2 0 004 0',
        'user' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0',
        'program' => 'M12 3l10 5-10 5L2 8zM6 10.5V16c0 1.5 3 3 6 3s6-1.5 6-3v-5.5',
    ];
    $nav = [
        'student' => [
            ['lms.home', __('Dashboard'), 'dashboard', 'lms.home'],
            ['lms.courses', __('My Courses'), 'courses', ['lms.courses', 'lms.course', 'lms.course.*', 'lms.topic*']],
            ['lms.assignments.mine', __('Assignments'), 'tasks', 'lms.assignments.mine'],
            ['lms.live', __('Live Sessions'), 'live', 'lms.live'],
            ['lms.portfolio.mine', __('My Portfolio'), 'work', ['lms.portfolio.mine', 'lms.portfolio.show']],
        ],
        'instructor' => [
            ['lms.home', __('Dashboard'), 'dashboard', 'lms.home'],
            ['lms.courses', __('My Courses'), 'courses', ['lms.courses', 'lms.course', 'lms.course.*', 'lms.topic*', 'lms.topics.*']],
            ['lms.grading.queue', __('Grading Queue'), 'tasks', 'lms.grading.queue'],
            ['lms.live', __('Live Sessions'), 'live', 'lms.live'],
            ['lms.roster', __('Class Roster'), 'people', 'lms.roster'],
        ],
        'admin' => [
            ['lms.home', __('Dashboard'), 'dashboard', 'lms.home'],
            ['admin.users.index', __('All Users'), 'people', 'admin.users.*'],
            ['lms.admin.index', __('LMS:Courses'), 'courses', ['lms.admin.index', 'lms.admin.course', 'lms.courses', 'lms.course', 'lms.course.*', 'lms.topic*', 'lms.topics.*', 'lms.assignment*', 'lms.quiz*', 'lms.rubrics*', 'lms.grading', 'lms.grades', 'lms.discussions*']],
            ['lms.admin.programs', __('Programs'), 'program', 'lms.admin.programs*'],
            ['lms.admin.terms', __('Semesters and intakes'), 'calendar', ['lms.admin.terms*', 'lms.admin.open*']],
            ['lms.admin.imports', __('Imports'), 'page', 'lms.admin.imports'],
            ['lms.grading.queue', __('Grading Queue'), 'tasks', 'lms.grading.queue'],
            ['lms.live', __('Live Sessions'), 'live', 'lms.live'],
            ['lms.analytics', __('Analytics'), 'chart', 'lms.analytics'],
            ['lms.roster', __('Class Roster'), 'people', 'lms.roster'],
            ['admin.landing.edit', __('Content Editor'), 'page', 'admin.landing.*'],
        ],
    ][$role];

    // Mini calendar: this month, with the days that have a live class marked.
    $month = now()->startOfMonth();
    $liveDays = LiveSession::query()
        ->whereIn('course_id', Course::query()->visibleTo($user)->select('id'))
        ->whereBetween('starts_at', [$month, $month->endOfMonth()])
        ->pluck('starts_at')->map(fn ($date) => $date->day)->unique()->all();
    $dayNames = $isArabic ? ['ح', 'ن', 'ث', 'ر', 'خ', 'ج', 'س'] : ['S', 'M', 'T', 'W', 'T', 'F', 'S'];

    $item = 'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition';
@endphp
<!doctype html>
<html lang="{{ $locale }}" dir="{{ $isArabic ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') · @endif{{ __('School LMS') }}</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500&family=IBM+Plex+Sans+Arabic:wght@400;500;600&family=Readex+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fluxAppearance
</head>
<body class="min-h-screen bg-paper font-body text-ink antialiased dark:bg-ink dark:text-paper">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:start-3 focus:z-50 focus:rounded-full focus:bg-signal focus:px-4 focus:py-2 focus:text-white">{{ __('Skip to content') }}</a>

    {{-- Phone: a top bar whose menu button opens the sidebar --}}
    <input type="checkbox" id="lms-menu" class="peer sr-only" aria-hidden="true">
    <div class="sticky top-0 z-30 flex h-14 items-center justify-between bg-ink px-4 text-paper lg:hidden">
        <a href="{{ route('home') }}" class="flex items-center gap-1.5 font-display text-lg font-bold" dir="ltr">LUMINUS<span class="size-2 rounded-full bg-signal"></span></a>
        <span class="ms-auto flex items-center">
            <x-hub.notification-bell />
            <x-hub.theme-toggle />
        </span>
        <label for="lms-menu" class="flex size-10 cursor-pointer items-center justify-center rounded-full hover:bg-white/10" aria-label="{{ __('Menu') }}">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </label>
    </div>
    <label for="lms-menu" class="fixed inset-0 z-30 hidden bg-black/60 peer-checked:block lg:!hidden" aria-hidden="true"></label>

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 start-0 z-40 flex w-64 -translate-x-full flex-col border-e border-white/10 bg-ink text-paper transition-transform peer-checked:translate-x-0 rtl:translate-x-full rtl:peer-checked:translate-x-0 lg:translate-x-0 rtl:lg:translate-x-0">
        <div class="flex items-center gap-3 border-b border-white/10 px-5 py-5">
            <a href="{{ route('home') }}" title="{{ __('Hub home') }}" class="flex items-center gap-1.5 font-display text-xl font-bold tracking-tight hover:text-signal" dir="ltr">LUMINUS<span class="size-2 rounded-full bg-signal"></span></a>
            <a href="{{ route('lms.home') }}" class="border-s border-white/15 ps-3 text-xs leading-tight text-dust-light hover:text-paper">{{ __('School LMS') }}</a>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="{{ __('School LMS') }}">
            <p class="scm-label px-3 pb-2 text-dust">{{ __('Navigation') }}</p>
            @foreach ($nav as [$route, $label, $icon, $pattern])
                @php($active = $pattern && request()->routeIs($pattern))
                @if ($route)
                    <a href="{{ route($route) }}" @class([$item, 'bg-white/10 font-medium text-paper' => $active, 'text-dust-light hover:bg-white/5 hover:text-paper' => ! $active]) @if ($active) aria-current="page" @endif>
                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icons[$icon] }}"/></svg>
                        <span>{{ $label }}</span>
                        @if ($active) <span class="ms-auto size-1.5 rounded-full bg-signal" aria-hidden="true"></span> @endif
                    </a>
                @else
                    <span class="{{ $item }} cursor-default text-dust/60">
                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icons[$icon] }}"/></svg>
                        <span>{{ $label }}</span>
                        <span class="ms-auto rounded-full bg-white/5 px-2 py-0.5 text-[10px]">{{ __('Soon') }}</span>
                    </span>
                @endif
            @endforeach

            @if ($canSwitch && ! $viewMode)
                <div class="mt-4 border-t border-white/10 pt-4">
                    <p class="scm-label px-3 pb-2 text-dust">{{ __('View') }}</p>
                    @foreach ($canSwitch as $mode)
                        <form method="POST" action="{{ route('lms.view-mode') }}">
                            @csrf
                            <input type="hidden" name="mode" value="{{ $mode }}">
                            <button type="submit" class="{{ $item }} w-full text-amber-300 hover:bg-amber-400/10">
                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="{{ $mode === 'student' ? 'M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8zM12 15a3 3 0 100-6 3 3 0 000 6z' : 'M12 3l10 5-10 5L2 8zM6 10.5V16c0 1.5 3 3 6 3s6-1.5 6-3v-5.5' }}"/>
                                </svg>
                                <span>{{ $mode === 'student' ? __('View as student') : __('View as instructor') }}</span>
                            </button>
                        </form>
                    @endforeach
                </div>
            @endif

            <div class="mt-4 border-t border-white/10 pt-4">
                <p class="scm-label px-3 pb-2 text-dust">{{ __('Account') }}</p>
                <a href="{{ route('profile.edit') }}" class="{{ $item }} text-dust-light hover:bg-white/5 hover:text-paper">
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icons['user'] }}"/></svg>
                    <span>{{ __('Profile & Settings') }}</span>
                </a>
                @php($unreadNotices = $user->unreadNotifications()->count())
                <a href="{{ route('notifications.index') }}" @class([$item, 'bg-white/10 text-paper' => request()->routeIs('notifications.*'), 'text-dust-light hover:bg-white/5 hover:text-paper' => ! request()->routeIs('notifications.*')])>
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icons['bell'] }}"/></svg>
                    <span>{{ __('Notifications') }}</span>
                    @if ($unreadNotices) <span class="ms-auto rounded-full bg-signal px-2 py-0.5 text-[10px] font-semibold text-white" dir="ltr">{{ $unreadNotices > 9 ? '9+' : $unreadNotices }}</span> @endif
                </a>
            </div>

            <div class="mt-4 border-t border-white/10 pt-4">
                <p class="scm-label px-3 pb-2 text-dust">{{ __('Calendar') }}</p>
                <div class="px-3">
                    <p class="text-sm font-medium">{{ now()->translatedFormat('F Y') }}</p>
                    <div class="mt-2 grid grid-cols-7 gap-y-1 text-center text-[11px]">
                        @foreach ($dayNames as $name) <span class="text-dust">{{ $name }}</span> @endforeach
                        @for ($blank = 0; $blank < now()->startOfMonth()->dayOfWeek; $blank++) <span></span> @endfor
                        @for ($day = 1; $day <= now()->daysInMonth; $day++)
                            <span @class(['mx-auto flex size-6 items-center justify-center rounded-full', 'bg-signal font-semibold text-white' => in_array($day, $liveDays, true), 'ring-1 ring-paper/50' => $day === now()->day]) dir="ltr">{{ $day }}</span>
                        @endfor
                    </div>
                    <p class="mt-2 flex items-center gap-2 text-[11px] text-dust"><span class="size-2 rounded-full bg-signal"></span>{{ __('Live class') }}</p>
                </div>
            </div>

            <div class="mt-4 border-t border-white/10 pt-4">
                <p class="scm-label px-3 pb-2 text-dust">{{ __('Language') }}</p>
                <div class="flex gap-2 px-3">
                    <a href="{{ route('locale.switch', 'ar') }}" lang="ar" @class(['flex-1 rounded-lg px-3 py-1.5 text-center text-sm', 'bg-white/10' => $isArabic, 'text-dust-light hover:bg-white/5' => ! $isArabic])>العربية</a>
                    <a href="{{ route('locale.switch', 'en') }}" lang="en" @class(['flex-1 rounded-lg px-3 py-1.5 text-center text-sm', 'bg-white/10' => ! $isArabic, 'text-dust-light hover:bg-white/5' => $isArabic])>English</a>
                </div>
            </div>

            <div class="mt-4 border-t border-white/10 pt-4">
                <a href="{{ route('home') }}" class="{{ $item }} text-dust-light hover:bg-white/5 hover:text-paper">
                    <svg class="size-4 shrink-0 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M19 12H5m6 6l-6-6 6-6"/></svg>
                    <span>{{ __('Creative Media Hub') }}</span>
                </a>
            </div>
        </nav>

        <div class="border-t border-white/10 px-3 py-4">
            <div class="flex items-center gap-3 px-2">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-ink-700 text-xs font-semibold">{{ $user->initials() }}</span>
                <span class="min-w-0">
                    <span class="block truncate text-sm font-medium">{{ $user->name }}</span>
                    <span class="block truncate text-xs text-dust">{{ ['admin' => __('Administrator'), 'instructor' => __('Instructor'), 'student' => __('Student')][$role] }}</span>
                </span>
                <span class="ms-auto flex items-center">
                    <x-hub.notification-bell />
                    <x-hub.theme-toggle />
                </span>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button type="submit" class="{{ $item }} w-full text-dust-light hover:bg-white/5 hover:text-signal">
                    <svg class="size-4 shrink-0 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5V3h4M16 17l5-5-5-5M21 12H9"/></svg>
                    <span>{{ __('Sign out') }}</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="lg:ps-64">
        @if ($viewMode)
            <div class="sticky top-14 z-30 flex flex-wrap items-center justify-between gap-3 bg-amber-400 px-4 py-2 text-sm font-medium text-ink lg:top-0" role="status">
                <span class="flex items-center gap-2">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8zM12 15a3 3 0 100-6 3 3 0 000 6z"/></svg>
                    {{ $viewMode === 'student' ? __('You are viewing the LMS as a student.') : __('You are viewing the LMS as an instructor.') }}
                </span>
                <form method="POST" action="{{ route('lms.view-mode') }}">
                    @csrf
                    <input type="hidden" name="mode" value="exit">
                    <button type="submit" class="rounded-lg bg-black/10 px-3 py-1 text-xs font-semibold hover:bg-black/20">{{ __('Exit view') }}</button>
                </form>
            </div>
        @endif
        <main id="main" class="min-h-screen">
            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
