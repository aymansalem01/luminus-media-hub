@extends('layouts.lms')

@section('title', __('Progress').' · '.$course->translated('title'))

@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 1, '.', ''), '0'), '.');
    $tone = [
        'at_risk' => 'bg-signal/15 text-signal-600 dark:text-signal',
        'needs_attention' => 'bg-amber-400/15 text-amber-600 dark:text-amber-400',
        'no_data' => 'bg-paper-200 text-dust dark:bg-ink-700',
        'on_track' => 'bg-sky-400/15 text-sky-700 dark:text-sky-300',
        'excelling' => 'bg-emerald-400/15 text-emerald-700 dark:text-emerald-300',
    ];
@endphp

@section('content')
    @include('lms.partials.course-header')

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid gap-3 sm:grid-cols-4">
            @foreach ([
                [__('Students'), $total],
                [__('Course average'), $average === null ? '—' : $fmt($average).'%'],
                [__('At risk'), $counts['at_risk'] ?? 0],
                [__('Excelling'), $counts['excelling'] ?? 0],
            ] as [$label, $value])
                <div class="rounded-2xl bg-paper-50 p-4 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <p class="text-sm text-dust">{{ $label }}</p>
                    <p class="mt-1 font-display text-2xl font-semibold" dir="ltr">{{ $value }}</p>
                </div>
            @endforeach
        </div>

        @if (($counts['at_risk'] ?? 0) > 0)
            <p role="status" class="rounded-2xl bg-signal/10 px-5 py-3 text-sm text-signal-600 dark:text-signal">
                {{ trans_choice('{1} 1 student is at risk: a low grade or work not handed in.|[2,*] :count students are at risk: low grades or work not handed in.', $counts['at_risk'], ['count' => $counts['at_risk']]) }}
            </p>
        @endif

        <nav class="flex flex-wrap gap-2 text-sm" aria-label="{{ __('Show') }}">
            <a href="{{ route('lms.course.progress', [$course, 'sort' => $sort]) }}" @class(['rounded-full px-3 py-1.5', 'bg-ink text-paper dark:bg-paper dark:text-ink' => ! $status, 'ring-1 ring-paper-200 hover:ring-signal dark:ring-ink-700' => $status])>{{ __('All') }} ({{ $total }})</a>
            @foreach ($labels as $key => $label)
                <a href="{{ route('lms.course.progress', [$course, 'status' => $key, 'sort' => $sort]) }}" @class(['rounded-full px-3 py-1.5', 'bg-ink text-paper dark:bg-paper dark:text-ink' => $status === $key, 'ring-1 ring-paper-200 hover:ring-signal dark:ring-ink-700' => $status !== $key])>{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
            @endforeach
        </nav>

        <div class="overflow-x-auto rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
            <table class="w-full text-sm">
                <thead class="text-xs text-dust">
                    <tr class="border-b border-paper-200 dark:border-ink-700">
                        @foreach ([['number', __('Student')], ['status', __('Status')], ['grade', __('Current grade')], ['submitted', __('Assignments handed in')]] as [$key, $label])
                            <th class="px-5 py-3 text-start font-medium">
                                <a href="{{ route('lms.course.progress', array_filter([$course, 'status' => $status, 'sort' => $key])) }}" @class(['hover:text-ink dark:hover:text-paper', 'text-ink underline decoration-signal underline-offset-4 dark:text-paper' => $sort === $key])>{{ $label }}</a>
                            </th>
                        @endforeach
                        <th class="hidden px-5 py-3 text-start font-medium md:table-cell">{{ __('Overdue') }}</th>
                        <th class="hidden px-5 py-3 text-start font-medium lg:table-cell">{{ __('Quizzes done') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-paper-200 dark:divide-ink-700">
                    @forelse ($rows as $row)
                        <tr>
                            <td class="px-5 py-3"><x-lms.student-name :student="$row['student']" class="font-medium" /></td>
                            <td class="px-5 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $tone[$row['status']] }}">{{ $labels[$row['status']] }}</span></td>
                            <td class="px-5 py-3" dir="ltr">{{ $row['grade'] === null ? '—' : $fmt($row['grade']).'%' }}</td>
                            <td class="px-5 py-3" dir="ltr">{{ $row['submitted'] }} / {{ $row['assignments'] }}</td>
                            <td @class(['hidden px-5 py-3 md:table-cell', 'font-medium text-signal-600 dark:text-signal' => $row['overdue'] > 0, 'text-dust' => $row['overdue'] === 0]) dir="ltr">{{ $row['overdue'] }}</td>
                            <td class="hidden px-5 py-3 text-dust lg:table-cell" dir="ltr">{{ $row['quizzes_done'] }} / {{ $row['quizzes'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-dust">{{ __('No students match.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="text-xs text-dust">{{ __('The current grade is the weighted grade from the gradebook, over every mark entered so far, released or not. Students see only released marks.') }}</p>
    </div>
@endsection
