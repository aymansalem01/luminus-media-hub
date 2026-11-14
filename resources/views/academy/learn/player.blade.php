@extends('layouts.academy')

@section('title', $lesson ? $lesson->translated('title').' · '.$course->translated('title') : $course->translated('title'))
@section('hideFooter', true)

@php
    $completedCount = count($completed);
    $percent = $total ? (int) round($completedCount * 100 / $total) : 0;
    $isComplete = $lesson && in_array($lesson->id, $completed, true);
    $otherLocale = app()->getLocale() === 'ar' ? 'en' : 'ar';
    $primaryContent = $lesson?->translated('content');
    $secondaryContent = $lesson ? $lesson->getAttribute('content_'.$otherLocale) : null;
    $showSecondary = filled($secondaryContent) && $secondaryContent !== $primaryContent;
    $currentModule = $lesson?->module;
    $extension = $lesson?->file_original_name ? strtolower(pathinfo($lesson->file_original_name, PATHINFO_EXTENSION)) : null;
@endphp

@section('content')
    {{-- Course bar ---------------------------------------------------------- --}}
    <div class="border-b border-paper-200 bg-paper-50 dark:border-ink-700 dark:bg-ink-900">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-8 gap-y-3 px-4 py-4 sm:px-6 lg:px-8">
            <nav class="min-w-0 flex-1 text-sm" aria-label="{{ __('Breadcrumb') }}">
                <ol class="flex min-w-0 items-center gap-2 text-dust">
                    <li><a href="{{ route('academy.learn.dashboard') }}" class="hover:text-ink dark:hover:text-paper">{{ __('My learning') }}</a></li>
                    <li aria-hidden="true">/</li>
                    <li class="truncate font-medium text-ink dark:text-paper" aria-current="page">{{ $course->translated('title') }}</li>
                </ol>
            </nav>

            <div class="flex w-full items-center gap-4 sm:w-auto">
                <span class="scm-label shrink-0 text-dust" dir="ltr">{{ $completedCount }}/{{ $total }}</span>
                <div class="h-1.5 w-full overflow-hidden rounded-full bg-paper-200 sm:w-48 dark:bg-ink-700"
                     role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"
                     aria-label="{{ __('Course progress') }}">
                    <div class="h-full rounded-full bg-signal transition-all" style="width: {{ $percent }}%"></div>
                </div>
                <span class="shrink-0 font-display text-sm font-semibold" dir="ltr">{{ $percent }}%</span>
            </div>
        </div>
    </div>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[minmax(0,1fr)_340px] lg:gap-12 lg:px-8 lg:py-12">
        {{-- Syllabus (mobile: collapsible, above the lesson) ------------------ --}}
        <aside class="lg:order-last">
            <details class="group rounded-3xl bg-paper-50 ring-1 ring-paper-200 lg:sticky lg:top-24 dark:bg-ink-800 dark:ring-ink-700" @if (! $lesson) open @endif data-syllabus>
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 lg:pointer-events-none">
                    <span>
                        <span class="scm-label block text-dust">{{ __('Course content') }}</span>
                        <span class="mt-1 block font-display font-semibold">
                            {{ trans_choice(':count lesson|:count lessons', $total, ['count' => $total]) }}
                        </span>
                    </span>
                    <svg class="size-5 text-dust transition group-open:rotate-180 lg:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                </summary>

                <div class="max-h-[70vh] overflow-y-auto border-t border-paper-200 px-3 pb-3 dark:border-ink-700">
                    @forelse ($course->modules as $module)
                        <div class="pt-4">
                            <p class="flex items-baseline gap-2 px-2 text-sm font-semibold">
                                <span class="scm-label text-dust" dir="ltr">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <span dir="{{ $module->translatedDirection('title') }}">{{ $module->translated('title') }}</span>
                            </p>
                            <ul class="mt-2 space-y-0.5">
                                @foreach ($module->lessons as $entry)
                                    @php
                                        $isCurrent = $lesson && $entry->id === $lesson->id;
                                        $isDone = in_array($entry->id, $completed, true);
                                    @endphp
                                    <li>
                                        <a href="{{ route('academy.learn.lesson', [$course, $entry]) }}"
                                           @if ($isCurrent) aria-current="page" @endif
                                           @class([
                                               'relative flex items-start gap-3 rounded-xl px-3 py-2.5 text-sm transition',
                                               'bg-ink text-paper dark:bg-paper dark:text-ink' => $isCurrent,
                                               'hover:bg-paper-200/60 dark:hover:bg-ink-700' => ! $isCurrent,
                                           ])>
                                            @if ($isDone)
                                                <span class="mt-0.5 flex size-4 shrink-0 items-center justify-center rounded-full bg-signal text-white">
                                                    <svg class="size-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="4" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                                                    <span class="sr-only">{{ __('Completed') }}</span>
                                                </span>
                                            @else
                                                <span @class(['mt-0.5 size-4 shrink-0 rounded-full border-2', 'border-signal' => $isCurrent, 'border-paper-300 dark:border-ink-600' => ! $isCurrent]) aria-hidden="true"></span>
                                            @endif
                                            <span class="min-w-0 flex-1 leading-snug" dir="{{ $entry->translatedDirection('title') }}">{{ $entry->translated('title') }}</span>
                                            @if ($entry->hasAttachment())
                                                <svg class="mt-0.5 size-4 shrink-0 opacity-50" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-label="{{ __('Has attachment') }}"><path d="M21 12.5l-8.5 8.5a5 5 0 01-7-7L14 5.5a3.5 3.5 0 015 5l-8.5 8.5a2 2 0 01-3-3L15 8"/></svg>
                                            @endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @empty
                        <p class="px-2 py-6 text-sm text-dust">{{ __('No modules yet.') }}</p>
                    @endforelse
                </div>
            </details>
        </aside>

        {{-- Lesson ------------------------------------------------------------ --}}
        <article class="min-w-0">
            @if ($lesson)
                <header>
                    <p class="scm-label flex flex-wrap items-center gap-x-3 gap-y-1 text-dust">
                        @if ($currentModule)
                            <span>{{ $currentModule->translated('title') }}</span>
                            <span aria-hidden="true">·</span>
                        @endif
                        <span>{{ __('Lesson :position of :total', ['position' => $position, 'total' => $total]) }}</span>
                    </p>
                    <h1 class="mt-3 font-display text-3xl font-bold leading-tight tracking-tight sm:text-4xl" dir="{{ $lesson->translatedDirection('title') }}">
                        {{ $lesson->translated('title') }}
                    </h1>
                </header>

                {{-- Live session --}}
                @if ($lesson->isLiveSession())
                    @php
                        $sessionState = $lesson->sessionState();
                        $sessionStart = $lesson->localSessionStart()?->locale(app()->getLocale());
                        $isHot = in_array($sessionState, ['soon', 'live'], true);
                    @endphp
                    <section @class([
                        'mt-8 overflow-hidden rounded-3xl',
                        'bg-signal text-white' => $isHot,
                        'bg-ink text-paper' => ! $isHot && $sessionState !== 'ended',
                        'bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700' => $sessionState === 'ended',
                    ]) aria-labelledby="live-session-heading">
                        <div class="flex flex-wrap items-center gap-6 p-6 sm:p-8">
                            <div class="min-w-0 flex-1">
                                <p id="live-session-heading" @class(['scm-label flex items-center gap-2', 'text-white/80' => $isHot, 'text-dust-light' => ! $isHot && $sessionState !== 'ended', 'text-dust' => $sessionState === 'ended'])>
                                    @if ($sessionState !== 'ended')
                                        <span @class(['size-2 rounded-full', 'animate-tally bg-white' => $isHot, 'bg-signal' => ! $isHot]) aria-hidden="true"></span>
                                    @endif
                                    @switch($sessionState)
                                        @case('live') {{ __('Live now') }} @break
                                        @case('soon') {{ __('Starting soon') }} @break
                                        @case('ended') {{ __('Session ended') }} @break
                                        @default {{ __('Live session') }}
                                    @endswitch
                                </p>

                                @if ($sessionStart)
                                    <p class="mt-3 font-display text-2xl font-bold sm:text-3xl">{{ $sessionStart->translatedFormat('l j F') }}</p>
                                    <p @class(['mt-1 text-sm', 'text-white/85' => $isHot, 'text-dust-light' => ! $isHot && $sessionState !== 'ended', 'text-dust' => $sessionState === 'ended'])>
                                        <span dir="ltr">{{ $sessionStart->format('H:i') }}–{{ $lesson->sessionEndsAt()->setTimezone(config('academy.timezone'))->format('H:i') }}</span>
                                        · {{ __(':minutes min', ['minutes' => $lesson->session_duration_minutes]) }}
                                        · {{ __(':city time', ['city' => __(config('academy.timezone_label'))]) }}
                                    </p>
                                @else
                                    <p class="mt-3 font-display text-xl font-semibold">{{ __('Join from the link below when your instructor starts the session.') }}</p>
                                @endif
                            </div>

                            @if (filled($lesson->meeting_url) && $sessionState !== 'ended')
                                <a href="{{ $lesson->meeting_url }}" target="_blank" rel="noopener noreferrer"
                                   @class([
                                       'scm-btn !px-7 !py-3 text-base',
                                       'bg-white text-signal-600 hover:bg-paper' => $isHot,
                                       'bg-signal text-white hover:bg-signal-600' => ! $isHot,
                                   ])>
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 10l4.55-2.28A1 1 0 0121 8.62v6.76a1 1 0 01-1.45.9L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                    {{ __('Join session') }}
                                </a>
                            @endif
                        </div>

                        @if (filled($lesson->meeting_url) && $sessionState !== 'ended')
                            <p @class(['truncate border-t px-6 py-3 font-mono text-xs sm:px-8', 'border-white/20 text-white/75' => $isHot, 'border-white/10 text-dust' => ! $isHot]) dir="ltr">
                                {{ $lesson->meeting_url }}
                            </p>
                        @endif
                    </section>
                @endif

                @if ($lesson->hasAttachment())
                    @php $media = $lesson->inlineMedia(); @endphp
                    @if ($media)
                        @php $mediaUrl = route('academy.learn.media', [$course, $lesson]); @endphp
                        <div class="mt-8 overflow-hidden rounded-3xl bg-ink ring-1 ring-ink-700">
                            @switch($media['kind'])
                                @case('video')
                                    <video class="aspect-video w-full bg-black" controls preload="metadata" playsinline controlslist="nodownload">
                                        <source src="{{ $mediaUrl }}" type="{{ $media['mime'] }}">
                                    </video>
                                    @break
                                @case('audio')
                                    <div class="flex items-center gap-5 p-6 text-paper">
                                        <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-signal">
                                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 18V5l12-2v13M9 18a3 3 0 11-6 0 3 3 0 016 0zm12-2a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        </span>
                                        <audio class="w-full" controls preload="metadata" src="{{ $mediaUrl }}"></audio>
                                    </div>
                                    @break
                                @case('image')
                                    <img class="max-h-[70vh] w-full object-contain" src="{{ $mediaUrl }}" alt="{{ $lesson->translated('title') }}" loading="lazy">
                                    @break
                                @case('pdf')
                                    <iframe class="hidden h-[75vh] w-full bg-white lg:block" src="{{ $mediaUrl }}" title="{{ $lesson->downloadName() }}"></iframe>
                                    @break
                            @endswitch
                        </div>
                    @endif

                    <div @class(['scm-frame flex flex-wrap items-center gap-5 rounded-3xl bg-ink p-6 text-paper sm:p-7', 'mt-8' => ! $media, 'mt-4' => $media])>
                        <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-ink-700 font-mono text-xs font-medium uppercase tracking-wider text-paper/80" dir="ltr">
                            {{ $extension ?: 'file' }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="scm-label text-dust">{{ __('Lesson resource') }}</p>
                            <p class="mt-1 truncate font-medium" dir="ltr">{{ $lesson->downloadName() }}</p>
                        </div>
                        <a href="{{ route('academy.learn.attachment', [$course, $lesson]) }}" class="scm-btn-light">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 4v12m0 0l-5-5m5 5l5-5M5 20h14"/></svg>
                            {{ __('Download') }}
                        </a>
                    </div>
                @endif

                @if (filled($primaryContent))
                    <div class="scm-prose mt-8 max-w-[70ch] text-ink/90 dark:text-paper/90" dir="{{ $lesson->translatedDirection('content') }}">{{ $primaryContent }}</div>
                @endif

                @if ($showSecondary)
                    <details class="mt-8 max-w-[70ch] rounded-2xl ring-1 ring-paper-200 dark:ring-ink-700">
                        <summary class="cursor-pointer px-5 py-4 text-sm font-medium text-dust hover:text-ink dark:hover:text-paper">
                            {{ $otherLocale === 'en' ? 'Read in English' : 'اقرأ بالعربية' }}
                        </summary>
                        <div class="scm-prose border-t border-paper-200 px-5 py-5 text-ink/80 dark:border-ink-700 dark:text-paper/80" dir="{{ $otherLocale === 'en' ? 'ltr' : 'rtl' }}" lang="{{ $otherLocale }}">{{ $secondaryContent }}</div>
                    </details>
                @endif

                {{-- Extra links --}}
                @if ($lesson->links->isNotEmpty())
                    <section class="mt-8 max-w-[70ch]" aria-labelledby="lesson-links-heading">
                        <h2 id="lesson-links-heading" class="scm-label text-dust">{{ __('Links') }}</h2>
                        <ul class="mt-3 divide-y divide-paper-200 overflow-hidden rounded-2xl ring-1 ring-paper-200 dark:divide-ink-700 dark:ring-ink-700">
                            @foreach ($lesson->links as $link)
                                <li>
                                    <a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer" class="group flex items-center gap-4 px-5 py-4 transition hover:bg-paper-50 dark:hover:bg-ink-800">
                                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-paper-200 text-ink group-hover:bg-signal group-hover:text-white dark:bg-ink-700 dark:text-paper">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 14a4 4 0 005.66 0l3-3a4 4 0 00-5.66-5.66l-1 1M14 10a4 4 0 00-5.66 0l-3 3a4 4 0 005.66 5.66l1-1"/></svg>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block font-medium">{{ $link->label }}</span>
                                            <span class="block truncate text-xs text-dust" dir="ltr">{{ $link->host() }}</span>
                                        </span>
                                        <svg class="size-4 shrink-0 text-dust rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17L17 7M9 7h8v8"/></svg>
                                        <span class="sr-only">{{ __('(opens in a new tab)') }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if (blank($primaryContent) && ! $lesson->hasAttachment() && ! $lesson->isLiveSession() && $lesson->links->isEmpty())
                    <div class="mt-8 rounded-3xl bg-paper-50 px-6 py-10 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                        {{ __('This lesson has no content yet.') }}
                    </div>
                @endif

                @if ($course->format !== 'recorded' && ! $lesson->isLiveSession())
                    <div class="mt-8 flex max-w-[70ch] gap-3 rounded-2xl bg-signal-soft px-5 py-4 text-sm text-signal-600 dark:bg-signal/10 dark:text-signal">
                        <span class="mt-1.5 size-2 shrink-0 rounded-full bg-signal" aria-hidden="true"></span>
                        <p>
                            @if ($course->format === 'live')
                                {{ __('This is a live course. Session times and joining links will be shared by your instructor.') }}
                            @else
                                {{ __('This is a private course. Your instructor will arrange session times with you directly.') }}
                            @endif
                        </p>
                    </div>
                @endif

                {{-- Completion + navigation --}}
                <footer class="mt-12 border-t border-paper-200 pt-8 dark:border-ink-700">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        @if ($isComplete)
                            <p class="flex items-center gap-3 font-medium">
                                <span class="flex size-8 items-center justify-center rounded-full bg-signal text-white">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                                </span>
                                {{ __('Lesson complete') }}
                            </p>
                        @else
                            <form method="POST" action="{{ route('academy.learn.complete', [$course, $lesson]) }}">
                                @csrf
                                <button type="submit" class="scm-btn-primary !px-6 !py-3">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                                    {{ __('Mark as complete') }}
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="mt-8 grid gap-3 sm:grid-cols-2">
                        @if ($previousLesson)
                            <a href="{{ route('academy.learn.lesson', [$course, $previousLesson]) }}" class="group rounded-2xl p-5 ring-1 ring-paper-200 transition hover:bg-paper-50 hover:ring-paper-300 dark:ring-ink-700 dark:hover:bg-ink-800">
                                <span class="scm-label flex items-center gap-2 text-dust">
                                    <svg class="size-3.5 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M19 12H5m6 6l-6-6 6-6"/></svg>
                                    {{ __('Previous') }}
                                </span>
                                <span class="mt-2 block font-medium leading-snug" dir="{{ $previousLesson->translatedDirection('title') }}">{{ $previousLesson->translated('title') }}</span>
                            </a>
                        @else
                            <span class="hidden sm:block"></span>
                        @endif

                        @if ($nextLesson)
                            <a href="{{ route('academy.learn.lesson', [$course, $nextLesson]) }}" class="group rounded-2xl bg-ink p-5 text-end text-paper transition hover:bg-ink-800 dark:bg-paper dark:text-ink dark:hover:bg-white">
                                <span class="scm-label flex items-center justify-end gap-2 text-dust">
                                    {{ __('Next') }}
                                    <svg class="size-3.5 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14m-6-6l6 6-6 6"/></svg>
                                </span>
                                <span class="mt-2 block font-medium leading-snug" dir="{{ $nextLesson->translatedDirection('title') }}">{{ $nextLesson->translated('title') }}</span>
                            </a>
                        @elseif ($percent === 100)
                            <div class="rounded-2xl bg-signal p-5 text-end text-white">
                                <span class="scm-label text-white/75">{{ __('That\'s a wrap') }}</span>
                                <span class="mt-2 block font-medium">{{ __('You have completed every lesson in this course.') }}</span>
                            </div>
                        @endif
                    </div>
                </footer>
            @else
                <div class="scm-frame rounded-3xl bg-paper-50 px-8 py-20 text-center ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <p class="scm-label text-dust">{{ __('Standby') }}</p>
                    <h1 class="mt-3 font-display text-2xl font-bold">{{ __('This course is still being prepared.') }}</h1>
                    <p class="mt-2 text-dust">{{ __('Lessons will appear here as soon as your instructor adds them.') }}</p>
                </div>
            @endif
        </article>
    </div>

    <script>
        // The syllabus is always expanded on large screens.
        (() => {
            const syllabus = document.querySelector('[data-syllabus]');
            const desktop = window.matchMedia('(min-width: 1024px)');
            const sync = () => { if (desktop.matches) syllabus.open = true; };
            sync();
            desktop.addEventListener('change', sync);
        })();
    </script>
@endsection
