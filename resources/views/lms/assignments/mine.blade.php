@extends('layouts.lms')

@section('title', __('Assignments'))

@php($fmt = fn ($number) => rtrim(rtrim(number_format((float) $number, 2), '0'), '.'))

@section('content')
    <x-lms.header :title="__('Assignments')" :eyebrow="__('School LMS')">
        <x-slot:description>{{ __('Everything due across your courses, soonest first.') }}</x-slot:description>
    </x-lms.header>

    <div class="mx-auto max-w-4xl space-y-4 px-4 py-8 sm:px-6 lg:px-8">
        @forelse ($assignments as $assignment)
            @php($entry = $entries->get($assignment->grade_item_id))
            <a href="{{ route('lms.assignment', [$assignment->course, $assignment]) }}" class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 transition hover:ring-signal dark:bg-ink-800 dark:ring-ink-700">
                <div class="min-w-0">
                    <p class="scm-label text-signal" dir="ltr">{{ $assignment->course->code }}</p>
                    <p class="mt-1 font-display text-lg font-semibold">{{ $assignment->title }}</p>
                    <p class="scm-label mt-1 text-dust" dir="ltr">{{ $assignment->due_at ? __('Due').' '.$assignment->due_at->format('D j M Y · H:i') : __('No due date') }}</p>
                </div>
                @if ($entry)
                    <span class="rounded-full bg-signal px-3 py-1 text-sm font-semibold text-white" dir="ltr">{{ $fmt($entry->score) }} / {{ $fmt($assignment->max_score) }}</span>
                @elseif ($assignment->submissions->isNotEmpty())
                    <span class="rounded-full bg-paper-200 px-3 py-1 text-xs dark:bg-ink-700">{{ __('Submitted') }}</span>
                @elseif ($assignment->isPastDue())
                    <span class="rounded-full bg-signal/10 px-3 py-1 text-xs text-signal-600">{{ __('Past due') }}</span>
                @else
                    <span class="rounded-full border border-paper-300 px-3 py-1 text-xs dark:border-ink-600">{{ __('Not submitted') }}</span>
                @endif
            </a>
        @empty
            <div class="rounded-2xl bg-paper-50 px-8 py-14 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('No assignments yet.') }}</div>
        @endforelse
    </div>
@endsection
