@extends('layouts.academy')

@section('title', __('Courses'))

@section('content')
    <section class="bg-ink text-paper">
        <div class="mx-auto max-w-7xl px-4 pb-12 pt-14 sm:px-6 lg:px-8 lg:pt-20">
            <p class="scm-label flex items-center gap-2 text-dust-light">
                <span class="size-2 rounded-full bg-signal" aria-hidden="true"></span>{{ __('The catalog') }}
            </p>
            <h1 class="mt-4 font-display text-4xl font-bold tracking-tight sm:text-5xl">{{ __('Find your next course') }}</h1>
            <p class="mt-4 max-w-xl leading-relaxed text-dust-light">{{ __('Every course is short, practical and built around making real work.') }}</p>

            <nav class="mt-10 -mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0" aria-label="{{ __('Filter by discipline') }}">
                <a href="{{ route('academy.catalog') }}"
                   @if (! $activeCategory) aria-current="page" @endif
                   @class(['shrink-0 rounded-full px-4 py-2 text-sm transition', 'bg-paper text-ink' => ! $activeCategory, 'bg-white/5 text-paper/80 ring-1 ring-white/10 hover:bg-white/10' => $activeCategory])>
                    {{ __('All') }}
                </a>
                @foreach ($categories as $key => $label)
                    <a href="{{ route('academy.catalog', ['category' => $key]) }}"
                       @if ($activeCategory === $key) aria-current="page" @endif
                       @class(['shrink-0 rounded-full px-4 py-2 text-sm transition', 'bg-paper text-ink' => $activeCategory === $key, 'bg-white/5 text-paper/80 ring-1 ring-white/10 hover:bg-white/10' => $activeCategory !== $key])>
                        {{ __($label) }}
                    </a>
                @endforeach
            </nav>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16" aria-live="polite">
        <p class="scm-label text-dust">
            {{ trans_choice(':count course|:count courses', $courses->count(), ['count' => $courses->count()]) }}
        </p>

        @if ($courses->isNotEmpty())
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($courses as $course)
                    <x-academy.course-card :course="$course" />
                @endforeach
            </div>
        @else
            <div class="scm-frame mt-6 rounded-3xl bg-paper-50 px-8 py-16 text-center ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                <p class="scm-label text-dust">{{ __('Standby') }}</p>
                <p class="mt-3 font-display text-xl font-semibold">{{ __('No courses here yet.') }}</p>
                @if ($activeCategory)
                    <a href="{{ route('academy.catalog') }}" class="scm-btn-ghost mt-6">{{ __('See all courses') }}</a>
                @endif
            </div>
        @endif
    </section>
@endsection
