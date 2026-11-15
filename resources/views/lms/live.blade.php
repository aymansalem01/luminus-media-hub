@extends('layouts.lms')

@section('title', __('Live Sessions'))

@section('content')
    <x-lms.header :title="__('Live Sessions')" :eyebrow="__('School LMS')">
        <x-slot:description>{{ __('Online classes across all your courses. Instructors schedule them inside each course.') }}</x-slot:description>
    </x-lms.header>

    <div class="mx-auto max-w-4xl space-y-4 px-4 py-8 sm:px-6 lg:px-8">
        @forelse ($sessions as $session)
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                <div class="min-w-0">
                    <p class="scm-label text-dust" dir="ltr">{{ $session->starts_at->format('D j M Y · H:i') }} · {{ $session->duration_minutes }}′</p>
                    <p class="mt-1 font-display text-lg font-semibold">{{ $session->title }}</p>
                    <a href="{{ route('lms.course.live', $session->course) }}" class="text-sm text-dust hover:text-signal">{{ $session->course->code }} · {{ $session->course->translated('title') }}</a>
                </div>
                @if (! $session->hasEnded())
                    <a href="{{ route('lms.live.join', [$session->course, $session]) }}" target="_blank" rel="noopener" class="scm-btn-primary">{{ __('Join class') }}</a>
                @elseif ($session->recording_url)
                    <a href="{{ $session->recording_url }}" target="_blank" rel="noopener noreferrer" class="scm-btn-ghost">{{ __('Watch recording') }}</a>
                @else
                    <span class="text-sm text-dust">{{ __('Ended') }}</span>
                @endif
            </div>
        @empty
            <div class="rounded-2xl bg-paper-50 px-8 py-14 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('No live classes scheduled.') }}</div>
        @endforelse
    </div>
@endsection
