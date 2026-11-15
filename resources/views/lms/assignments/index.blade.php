@extends('layouts.lms')

@section('title', __('Assignments'))

@section('content')
    @include('lms.partials.course-header')

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        @include('admin.partials.flash')

        @if ($canTeach)
            <div class="mb-6 flex justify-end">
                <a href="{{ route('lms.assignments.create', $course) }}" class="scm-btn-primary">{{ __('New assignment') }}</a>
            </div>
        @endif

        <div class="space-y-4">
            @forelse ($assignments as $assignment)
                @php($mine = $assignment->submissions->first())
                @php($entry = $entries->get($assignment->grade_item_id))
                <a href="{{ route('lms.assignment', [$course, $assignment]) }}" class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 transition hover:ring-signal dark:bg-ink-800 dark:ring-ink-700">
                    <div class="min-w-0">
                        <p class="font-display text-lg font-semibold">{{ $assignment->title }}</p>
                        <p class="scm-label mt-1 text-dust" dir="ltr">
                            {{ $assignment->due_at ? __('Due').' '.$assignment->due_at->format('D j M Y · H:i') : __('No due date') }}
                            · {{ rtrim(rtrim(number_format($assignment->max_score, 2), '0'), '.') }} {{ __('pts') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2 text-sm">
                        @if ($canTeach)
                            @if ($assignment->status === 'draft') <span class="rounded-full bg-paper-200 px-3 py-1 text-xs dark:bg-ink-700">{{ __('Draft') }}</span> @endif
                            <span class="text-dust">{{ trans_choice(':count submission|:count submissions', $assignment->submissions_count, ['count' => $assignment->submissions_count]) }}</span>
                        @elseif ($entry)
                            <span class="rounded-full bg-signal px-3 py-1 font-semibold text-white" dir="ltr">{{ rtrim(rtrim(number_format($entry->score, 2), '0'), '.') }} / {{ rtrim(rtrim(number_format($assignment->max_score, 2), '0'), '.') }}</span>
                        @elseif ($mine)
                            <span class="rounded-full bg-paper-200 px-3 py-1 text-xs dark:bg-ink-700">{{ __('Submitted') }}</span>
                        @elseif ($assignment->isPastDue())
                            <span class="rounded-full bg-signal/10 px-3 py-1 text-xs text-signal-600">{{ __('Past due') }}</span>
                        @else
                            <span class="rounded-full border border-paper-300 px-3 py-1 text-xs dark:border-ink-600">{{ __('Not submitted') }}</span>
                        @endif
                    </div>
                </a>
            @empty
                <p class="rounded-2xl bg-paper-50 px-8 py-12 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('No assignments yet.') }}</p>
            @endforelse
        </div>
    </div>
@endsection
