@extends('layouts.academy')

@section('title', __('My learning'))

@php
    $inProgress = $courses->filter(fn ($course) => $progress[$course->id]['percent'] < 100);
    $finished = $courses->filter(fn ($course) => $progress[$course->id]['total'] > 0 && $progress[$course->id]['percent'] === 100);
    $resume = $inProgress->first(fn ($course) => $progress[$course->id]['done'] > 0) ?? $inProgress->first();
@endphp

@section('content')
    <x-academy.page-header :title="__('Welcome back, :name', ['name' => \Illuminate\Support\Str::before(auth()->user()->name, ' ')])" :eyebrow="__('My learning')">
        <x-slot:description>
            @if ($courses->isEmpty())
                {{ __('You are not enrolled in any courses yet.') }}
            @else
                {{ trans_choice(':count course in your list|:count courses in your list', $courses->count(), ['count' => $courses->count()]) }}
            @endif
        </x-slot:description>
        <x-slot:actions>
            <a href="{{ route('academy.catalog') }}" class="scm-btn-ghost">{{ __('Browse courses') }}</a>
        </x-slot:actions>
    </x-academy.page-header>

    <div class="mx-auto max-w-7xl space-y-14 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
        @if ($courses->isEmpty())
            <div class="scm-frame rounded-3xl bg-paper-50 px-8 py-16 text-center ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                <p class="scm-label text-dust">{{ __('Standby') }}</p>
                <p class="mt-3 font-display text-xl font-semibold">{{ __('Your courses will appear here.') }}</p>
                <p class="mx-auto mt-2 max-w-md text-dust">{{ __('Once the school team opens a course on your account, it shows up here with your progress.') }}</p>
                <a href="{{ route('academy.catalog') }}" class="scm-btn-primary mt-8">{{ __('Browse courses') }}</a>
            </div>
        @endif

        {{-- Upcoming live sessions ----------------------------------------------- --}}
        @if ($upcomingSessions->isNotEmpty())
            <section aria-labelledby="sessions-heading">
                <h2 id="sessions-heading" class="scm-label flex items-center gap-2 text-dust">
                    <span class="size-2 animate-tally rounded-full bg-signal" aria-hidden="true"></span>{{ __('Upcoming live sessions') }}
                </h2>
                <ul class="mt-4 grid gap-3">
                    @foreach ($upcomingSessions as $entry)
                        @php
                            $sessionLesson = $entry['lesson'];
                            $sessionCourse = $entry['course'];
                            $state = $sessionLesson->sessionState();
                            $start = $sessionLesson->localSessionStart()->locale(app()->getLocale());
                            $isHot = in_array($state, ['soon', 'live'], true);
                        @endphp
                        <li @class(['flex flex-wrap items-center gap-5 rounded-3xl p-5 sm:p-6', 'bg-signal text-white' => $isHot, 'bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700' => ! $isHot])>
                            <div @class(['w-16 shrink-0 rounded-2xl py-2 text-center', 'bg-white/15' => $isHot, 'bg-ink text-paper dark:bg-paper dark:text-ink' => ! $isHot])>
                                <span class="block text-xs">{{ $start->translatedFormat('M') }}</span>
                                <span class="block font-display text-2xl font-bold leading-none" dir="ltr">{{ $start->format('j') }}</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p @class(['text-xs', 'text-white/80' => $isHot, 'text-dust' => ! $isHot])>
                                    @if ($state === 'live') {{ __('Live now') }} · @elseif ($state === 'soon') {{ __('Starting soon') }} · @endif
                                    {{ $start->translatedFormat('l') }} <span dir="ltr">{{ $start->format('H:i') }}</span>
                                    · <span dir="{{ $sessionCourse->translatedDirection('title') }}">{{ $sessionCourse->translated('title') }}</span>
                                </p>
                                <p class="mt-1 font-display text-lg font-semibold leading-snug" dir="{{ $sessionLesson->translatedDirection('title') }}">{{ $sessionLesson->translated('title') }}</p>
                            </div>
                            <div class="flex gap-2">
                                @if (filled($sessionLesson->meeting_url))
                                    <a href="{{ $sessionLesson->meeting_url }}" target="_blank" rel="noopener noreferrer" @class(['scm-btn !py-2', 'bg-white text-signal-600 hover:bg-paper' => $isHot, 'bg-signal text-white hover:bg-signal-600' => ! $isHot])>{{ __('Join session') }}</a>
                                @endif
                                <a href="{{ route('academy.learn.lesson', [$sessionCourse, $sessionLesson]) }}" @class(['scm-btn-ghost !py-2', 'text-white' => $isHot])>{{ __('Details') }}</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Resume ------------------------------------------------------------ --}}
        @if ($resume)
            @php $resumeProgress = $progress[$resume->id]; @endphp
            <section aria-labelledby="resume-heading">
                <h2 id="resume-heading" class="scm-label text-dust">{{ __('Pick up where you left off') }}</h2>
                <a href="{{ route('academy.learn.course', $resume) }}" class="group mt-4 grid overflow-hidden rounded-[28px] bg-ink text-paper transition hover:shadow-2xl hover:shadow-ink/20 md:grid-cols-[1fr_auto]">
                    <div class="relative p-8 sm:p-10">
                        <div class="pointer-events-none absolute -top-20 end-0 size-72 rounded-full bg-signal/20 blur-3xl" aria-hidden="true"></div>
                        <p class="scm-label relative flex items-center gap-2 text-dust-light">
                            <span class="size-2 animate-tally rounded-full bg-signal" aria-hidden="true"></span>
                            {{ __(\App\Models\Course::categories()[$resume->category] ?? $resume->category) }}
                        </p>
                        <p class="relative mt-4 font-display text-2xl font-bold sm:text-3xl" dir="{{ $resume->translatedDirection('title') }}">{{ $resume->translated('title') }}</p>
                        <div class="relative mt-8 flex items-center gap-4">
                            <div class="h-1.5 w-full max-w-sm overflow-hidden rounded-full bg-white/10" role="progressbar" aria-valuenow="{{ $resumeProgress['percent'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('Course progress') }}">
                                <div class="h-full rounded-full bg-signal" style="width: {{ $resumeProgress['percent'] }}%"></div>
                            </div>
                            <span class="font-display text-sm font-semibold" dir="ltr">{{ $resumeProgress['percent'] }}%</span>
                        </div>
                    </div>
                    <div class="flex items-center border-t border-white/10 p-8 md:border-s md:border-t-0 sm:p-10">
                        <span class="scm-btn-primary !px-7 !py-3 text-base">
                            {{ $resumeProgress['done'] > 0 ? __('Continue') : __('Start course') }}
                            <svg class="size-4 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </span>
                    </div>
                </a>
            </section>
        @endif

        {{-- All courses ------------------------------------------------------- --}}
        @foreach ([['heading' => __('In progress'), 'list' => $inProgress], ['heading' => __('Completed'), 'list' => $finished]] as $group)
            @if ($group['list']->isNotEmpty())
                <section>
                    <h2 class="font-display text-xl font-semibold">{{ $group['heading'] }}</h2>
                    <ul class="mt-5 grid gap-4 md:grid-cols-2">
                        @foreach ($group['list'] as $course)
                            @php $p = $progress[$course->id]; @endphp
                            <li>
                                <a href="{{ route('academy.learn.course', $course) }}" class="group flex h-full flex-col rounded-3xl bg-paper-50 p-6 ring-1 ring-paper-200 transition hover:ring-paper-300 dark:bg-ink-800 dark:ring-ink-700 dark:hover:ring-ink-600">
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="min-w-0">
                                            <p class="text-xs text-dust">
                                                {{ __(\App\Models\Course::categories()[$course->category] ?? $course->category) }}
                                                · {{ __(\App\Models\Course::formats()[$course->format] ?? $course->format) }}
                                            </p>
                                            <p class="mt-1.5 font-display text-lg font-semibold leading-snug" dir="{{ $course->translatedDirection('title') }}">{{ $course->translated('title') }}</p>
                                        </div>
                                        @if ($p['percent'] === 100)
                                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-signal text-white">
                                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                                                <span class="sr-only">{{ __('Completed') }}</span>
                                            </span>
                                        @endif
                                    </div>
                                    <div class="mt-auto pt-6">
                                        <div class="flex items-center justify-between text-xs text-dust">
                                            <span>{{ __(':done of :total lessons', ['done' => $p['done'], 'total' => $p['total']]) }}</span>
                                            <span class="font-display font-semibold text-ink dark:text-paper" dir="ltr">{{ $p['percent'] }}%</span>
                                        </div>
                                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-paper-200 dark:bg-ink-700" aria-hidden="true">
                                            <div class="h-full rounded-full bg-signal" style="width: {{ $p['percent'] }}%"></div>
                                        </div>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endforeach
    </div>
@endsection
