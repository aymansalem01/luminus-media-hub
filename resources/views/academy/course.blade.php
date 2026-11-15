@extends('layouts.academy')

@section('title', $course->translated('title'))
@section('description', \Illuminate\Support\Str::limit((string) $course->translated('description'), 155))

@php
    $categories = \App\Models\Course::categories();
    $formats = \App\Models\Course::formats();
    $lessonCount = $course->allLessons()->count();
    $description = $course->translated('description');
@endphp

@section('content')
    <section class="relative overflow-hidden bg-ink text-paper">
        <div class="pointer-events-none absolute -top-32 start-[-10%] size-[520px] rounded-full bg-signal/15 blur-[120px]" aria-hidden="true"></div>

        <div class="relative mx-auto grid max-w-7xl gap-12 px-4 pb-16 pt-10 sm:px-6 lg:grid-cols-[minmax(0,1fr)_380px] lg:px-8 lg:pb-20">
            <div>
                <a href="{{ route('academy.catalog') }}" class="inline-flex items-center gap-2 text-sm text-dust-light hover:text-paper">
                    <svg class="size-4 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5m6 6l-6-6 6-6"/></svg>
                    {{ __('All courses') }}
                </a>

                <div class="mt-10 flex flex-wrap items-center gap-2">
                    <a href="{{ route('academy.catalog', ['category' => $course->category]) }}" class="rounded-full bg-white/10 px-3 py-1 text-xs hover:bg-white/15">
                        {{ __($categories[$course->category] ?? $course->category) }}
                    </a>
                    <span @class(['inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs', 'bg-signal text-white' => $course->format === 'live', 'bg-white/10' => $course->format !== 'live'])>
                        @if ($course->format === 'live')
                            <span class="size-1.5 animate-tally rounded-full bg-white" aria-hidden="true"></span>
                        @endif
                        {{ __($formats[$course->format] ?? $course->format) }}
                    </span>
                    @unless ($course->isPublished())
                        <x-academy.status-pill :status="$course->status" />
                    @endunless
                </div>

                <h1 class="mt-5 font-display text-4xl font-bold leading-tight tracking-tight sm:text-5xl" dir="{{ $course->translatedDirection('title') }}">
                    {{ $course->translated('title') }}
                </h1>

                @if (filled($description))
                    <p class="mt-6 max-w-2xl whitespace-pre-line text-lg leading-relaxed text-dust-light" dir="{{ $course->translatedDirection('description') }}">{{ $description }}</p>
                @endif
            </div>

            {{-- Enrollment card --}}
            <aside class="lg:pt-16">
                <div class="scm-frame rounded-3xl bg-paper p-7 text-ink">
                    <p class="scm-label text-dust">{{ __('Course fee') }}</p>
                    <p class="mt-2 font-display text-4xl font-bold" dir="ltr">
                        @if ($course->price_cents === 0)
                            {{ __('Free') }}
                        @else
                            ${{ number_format($course->price_cents / 100, $course->price_cents % 100 === 0 ? 0 : 2) }}
                        @endif
                    </p>

                    <dl class="mt-6 grid grid-cols-2 gap-4 border-y border-paper-200 py-5 text-sm">
                        <div>
                            <dt class="text-dust">{{ __('Modules') }}</dt>
                            <dd class="mt-1 font-display text-xl font-semibold" dir="ltr">{{ $course->modules->count() }}</dd>
                        </div>
                        <div>
                            <dt class="text-dust">{{ __('Lessons') }}</dt>
                            <dd class="mt-1 font-display text-xl font-semibold" dir="ltr">{{ $lessonCount }}</dd>
                        </div>
                    </dl>

                    <div class="mt-6">
                        @if ($isEnrolled)
                            <a href="{{ route('academy.learn.course', $course) }}" class="scm-btn-primary w-full !py-3">
                                {{ __('Continue learning') }}
                                <svg class="size-4 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </a>
                        @elseif (auth()->check() && auth()->user()->can('learn', $course))
                            <a href="{{ route('academy.learn.course', $course) }}" class="scm-btn-primary w-full !py-3">{{ __('Preview as learner') }}</a>
                        @elseif ($isPending)
                            <p class="rounded-2xl bg-paper-200/60 p-4 text-sm leading-relaxed">{{ __('Your request is waiting for the team to approve it.') }}</p>
                        @elseif (auth()->check() && $course->acceptsSelfSignup() && auth()->user()->account_type === \App\Enums\AccountType::ShortCourseStudent)
                            <form method="POST" action="{{ route('academy.join.request', $course) }}">
                                @csrf
                                <button type="submit" class="scm-btn-primary w-full !py-3">{{ __('Request a place') }}</button>
                            </form>
                        @elseif (auth()->check())
                            <p class="rounded-2xl bg-paper-200/60 p-4 text-sm leading-relaxed">
                                {{ __('Course access is opened by the school team. Your account is ready — share your email with them to be enrolled:') }}
                                <span class="mt-2 block font-medium" dir="ltr">{{ auth()->user()->email }}</span>
                            </p>
                        @elseif ($course->acceptsSelfSignup())
                            <a href="{{ route('academy.join', $course) }}" class="scm-btn-primary w-full !py-3">{{ __('Register for this course') }}</a>
                            <p class="mt-3 text-center text-sm text-dust">
                                {{ __('Already have one?') }}
                                <a href="{{ route('login') }}" class="font-medium text-ink underline decoration-signal underline-offset-4">{{ __('Sign in') }}</a>
                            </p>
                        @else
                            @if (Route::has('register'))<a href="{{ route('register') }}" class="scm-btn-primary w-full !py-3">{{ __('Create an account to join') }}</a>@else<a href="{{ route('login') }}" class="scm-btn-primary w-full !py-3">{{ __('Sign in to join') }}</a>@endif
                            <p class="mt-3 text-center text-sm text-dust">
                                {{ __('Already have one?') }}
                                <a href="{{ route('login') }}" class="font-medium text-ink underline decoration-signal underline-offset-4">{{ __('Sign in') }}</a>
                            </p>
                        @endif
                    </div>
                </div>
            </aside>
        </div>
    </section>

    {{-- Syllabus --}}
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-20" aria-labelledby="syllabus-heading">
        <div class="max-w-3xl">
            <p class="scm-label text-signal">{{ __('Syllabus') }}</p>
            <h2 id="syllabus-heading" class="mt-3 font-display text-3xl font-bold tracking-tight">{{ __('What you will cover') }}</h2>

            @if ($course->modules->isNotEmpty())
                <ol class="mt-8 space-y-3">
                    @foreach ($course->modules as $module)
                        <li>
                            <details class="group rounded-3xl bg-paper-50 ring-1 ring-paper-200 open:ring-paper-300 dark:bg-ink-800 dark:ring-ink-700" @if ($loop->first) open @endif>
                                <summary class="flex cursor-pointer list-none items-center gap-5 p-5 sm:p-6">
                                    <span class="font-display text-2xl font-bold text-signal" dir="ltr">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-display text-lg font-semibold" dir="{{ $module->translatedDirection('title') }}">{{ $module->translated('title') }}</span>
                                        <span class="text-sm text-dust">{{ trans_choice(':count lesson|:count lessons', $module->lessons->count(), ['count' => $module->lessons->count()]) }}</span>
                                    </span>
                                    <svg class="size-5 shrink-0 text-dust transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                                </summary>
                                @if ($module->lessons->isNotEmpty())
                                    <ul class="border-t border-paper-200 px-5 py-3 sm:px-6 dark:border-ink-700">
                                        @foreach ($module->lessons as $lesson)
                                            <li class="flex items-center gap-4 py-2.5 text-sm">
                                                <span class="scm-label w-6 text-dust" dir="ltr">{{ $loop->iteration }}</span>
                                                <span class="flex-1" dir="{{ $lesson->translatedDirection('title') }}">{{ $lesson->translated('title') }}</span>
                                                @if ($lesson->hasAttachment())
                                                    <svg class="size-4 text-dust" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-label="{{ __('Has attachment') }}"><path d="M21 12.5l-8.5 8.5a5 5 0 01-7-7L14 5.5a3.5 3.5 0 015 5l-8.5 8.5a2 2 0 01-3-3L15 8"/></svg>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </details>
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="mt-6 rounded-3xl bg-paper-50 p-6 text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('The syllabus for this course is being finalised.') }}</p>
            @endif
        </div>
    </section>
@endsection
