@extends('layouts.lms')

@section('title', __('My Grades'))

@php($fmt = fn ($number) => rtrim(rtrim(number_format((float) $number, 2, '.', ''), '0'), '.'))

@section('content')
    @include('lms.partials.course-header')

    <div class="mx-auto max-w-4xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <section class="rounded-2xl bg-ink p-6 text-paper">
            <p class="scm-label text-dust-light">{{ __('Course grade so far') }}</p>
            <p class="mt-2 font-display text-5xl font-bold" dir="ltr">{{ $standing['percent'] !== null ? $fmt($standing['percent']).'%' : '—' }}</p>
            <p class="mt-2 text-sm text-dust-light">{{ __('Based on the :weight% of the course that has been graded and released.', ['weight' => $fmt($standing['weight_graded'])]) }}</p>
        </section>

        <ul class="divide-y divide-paper-200 overflow-hidden rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:divide-ink-700 dark:bg-ink-800 dark:ring-ink-700">
            @forelse ($items as $item)
                @php($entry = $entries->get($item->id))
                <li class="px-5 py-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <span>
                            <span class="block font-medium">{{ $item->name }}</span>
                            <span class="scm-label text-dust" dir="ltr">{{ __('Weight') }} {{ $fmt($item->weight_percent) }}%</span>
                        </span>
                        <span class="font-display text-lg font-semibold" dir="ltr">{{ $entry && $entry->score !== null ? $fmt($entry->score) : '—' }} / {{ $fmt($item->max_score) }}</span>
                    </div>
                    @if ($entry && filled($entry->feedback))
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-dust" dir="auto">{{ $entry->feedback }}</p>
                    @endif
                </li>
            @empty
                <li class="px-5 py-12 text-center text-dust">{{ __('No grades yet') }}</li>
            @endforelse
        </ul>
    </div>
@endsection
