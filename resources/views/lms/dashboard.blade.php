@extends('layouts.academy')

@section('title', __('School LMS'))

@section('content')
    <x-academy.page-header :title="__('Welcome, :name', ['name' => auth()->user()->name])" :eyebrow="__('School LMS')">
        @can('administer', \App\Models\Lms\Course::class)
            <x-slot:actions>
                <a href="{{ route('lms.admin.index') }}" class="scm-btn-primary">{{ __('Manage courses') }}</a>
            </x-slot:actions>
        @endcan
    </x-academy.page-header>

    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-10 sm:px-6 lg:grid-cols-[minmax(0,1fr)_340px] lg:px-8">
        <section aria-labelledby="courses-heading">
            <h2 id="courses-heading" class="font-display text-lg font-semibold">{{ __('My courses') }}</h2>

            @if ($courses->isEmpty())
                <div class="mt-5 rounded-3xl bg-paper-50 px-8 py-14 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    {{ __('You have no courses yet. They appear here once the college adds you.') }}
                </div>
            @else
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    @foreach ($courses as $course)
                        <a href="{{ route('lms.course', $course) }}" class="group flex flex-col rounded-3xl bg-paper-50 p-6 ring-1 ring-paper-200 transition hover:ring-signal dark:bg-ink-800 dark:ring-ink-700">
                            <p class="scm-label text-signal" dir="ltr">{{ $course->code }}</p>
                            <h3 class="mt-2 font-display text-xl font-semibold" dir="{{ $course->translatedDirection('title') }}">{{ $course->translated('title') }}</h3>
                            <p class="mt-1 flex-1 text-sm text-dust">{{ $course->program?->translated('name') }}</p>
                            <p class="mt-5 flex items-center justify-between text-sm text-dust">
                                <span>{{ trans_choice(':count lesson|:count lessons', $course->lessons_count, ['count' => $course->lessons_count]) }}</span>
                                @unless ($course->isPublished())
                                    <span class="rounded-full bg-paper-200 px-3 py-1 text-xs dark:bg-ink-700">{{ __('Draft') }}</span>
                                @endunless
                            </p>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        <aside aria-labelledby="live-heading">
            <h2 id="live-heading" class="font-display text-lg font-semibold">{{ __('Upcoming live classes') }}</h2>
            @forelse ($upcoming as $session)
                <div class="mt-4 rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <p class="scm-label text-dust" dir="ltr">{{ $session->starts_at->format('D j M · H:i') }}</p>
                    <p class="mt-1 font-medium">{{ $session->title }}</p>
                    <p class="text-sm text-dust">{{ $session->course->translated('title') }}</p>
                    <a href="{{ route('lms.live.join', [$session->course, $session]) }}" target="_blank" rel="noopener" class="scm-btn-primary mt-4 w-full !py-2 text-sm">{{ __('Join class') }}</a>
                </div>
            @empty
                <p class="mt-4 text-sm text-dust">{{ __('No live classes scheduled.') }}</p>
            @endforelse
        </aside>
    </div>
@endsection
