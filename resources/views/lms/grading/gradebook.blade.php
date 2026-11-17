@extends('layouts.lms')

@section('title', __('Grading'))

@php
    $fmt = fn ($number) => rtrim(rtrim(number_format((float) $number, 2, '.', ''), '0'), '.');
    $input = 'block w-full rounded-lg border-0 bg-white px-2 py-1.5 text-sm text-ink ring-1 ring-paper-300 focus:outline-none focus:ring-2 focus:ring-signal dark:bg-ink-900 dark:text-paper dark:ring-ink-600';
    $weightOk = abs($totalWeight - 100) < 0.01;
@endphp

@section('content')
    @include('lms.partials.course-header')

    <div class="mx-auto max-w-7xl space-y-10 px-4 py-8 sm:px-6 lg:px-8">
        @include('admin.partials.flash')
        @error('items') <div role="alert" class="rounded-2xl bg-signal/10 px-5 py-4 text-sm text-signal-600">{{ $message }}</div> @enderror

        {{-- ── Grade setup: items and weights ── --}}
        <section>
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-semibold">{{ __('Grade items') }}</h2>
                    <p class="text-sm text-dust">{{ __('Each assignment adds its own item. Add manual items for anything else, such as attendance or a final exam.') }}</p>
                </div>
                <p @class(['rounded-full px-4 py-1.5 text-sm font-medium', 'bg-ink text-paper dark:bg-paper dark:text-ink' => $weightOk, 'bg-signal/10 text-signal-600' => ! $weightOk])>
                    {{ __('Total weight') }}: <span dir="ltr">{{ $fmt($totalWeight) }}%</span>@unless ($weightOk) · {{ __('should be 100%') }}@endunless
                </p>
            </div>

            <form id="items-form" method="POST" action="{{ route('lms.grading.items', $course) }}">@csrf</form>
            <div class="overflow-x-auto rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                <table class="w-full min-w-[640px] text-sm">
                    <thead>
                        <tr class="text-start text-dust">
                            <th class="px-4 py-3 text-start font-medium">{{ __('Item') }}</th>
                            <th class="w-28 px-4 py-3 text-start font-medium">{{ __('Type') }}</th>
                            <th class="w-28 px-4 py-3 text-start font-medium">{{ __('Maximum') }}</th>
                            <th class="w-28 px-4 py-3 text-start font-medium">{{ __('Weight %') }}</th>
                            <th class="w-24"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            @php($manual = $item->linked_type === 'manual')
                            <tr class="border-t border-paper-200 dark:border-ink-700">
                                <td class="px-4 py-2">
                                    @if ($manual)
                                        <input form="items-form" type="text" name="items[{{ $item->id }}][name]" value="{{ $item->name }}" maxlength="255" class="{{ $input }}">
                                    @else
                                        {{ $item->name }}
                                    @endif
                                </td>
                                <td class="px-4 py-2 text-dust">{{ ['manual' => __('Manual'), 'assignment' => __('Assignment'), 'quiz' => __('Quiz')][$item->linked_type] ?? $item->linked_type }}</td>
                                <td class="px-4 py-2">
                                    @if ($manual)
                                        <input form="items-form" type="number" name="items[{{ $item->id }}][max_score]" value="{{ $fmt($item->max_score) }}" min="1" max="1000" step="0.01" dir="ltr" class="{{ $input }}">
                                    @else
                                        <span dir="ltr">{{ $fmt($item->max_score) }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2"><input form="items-form" type="number" name="items[{{ $item->id }}][weight_percent]" value="{{ $fmt($item->weight_percent) }}" min="0" max="100" step="0.01" dir="ltr" required class="{{ $input }}"></td>
                                <td class="px-4 py-2 text-end">
                                    @if ($manual)
                                        <form method="POST" action="{{ route('lms.grading.items.destroy', [$course, $item]) }}" onsubmit="return confirm(@js(__('Delete this grade item and its scores?')))">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-xs text-dust underline hover:text-signal">{{ __('Delete') }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <tr class="border-t border-paper-200 bg-paper-100/60 dark:border-ink-700 dark:bg-ink-700/40">
                            <td class="px-4 py-2"><input form="items-form" type="text" name="new[name]" maxlength="255" class="{{ $input }}" placeholder="{{ __('Add a manual item, e.g. Final exam') }}"></td>
                            <td class="px-4 py-2 text-dust">{{ __('Manual') }}</td>
                            <td class="px-4 py-2"><input form="items-form" type="number" name="new[max_score]" value="100" min="1" max="1000" step="0.01" dir="ltr" class="{{ $input }}"></td>
                            <td class="px-4 py-2"><input form="items-form" type="number" name="new[weight_percent]" value="0" min="0" max="100" step="0.01" dir="ltr" class="{{ $input }}"></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <button form="items-form" type="submit" class="scm-btn-primary mt-4">{{ __('Save grade items') }}</button>
        </section>

        {{-- ── Gradebook: every student against every item ── --}}
        <section>
            <h2 class="font-display text-lg font-semibold">{{ __('Gradebook') }}</h2>
            <p class="mb-4 text-sm text-dust">{{ __('Type scores here, or grade submissions from the Assignments tab. A dot marks a grade the student cannot see yet.') }}</p>

            @if ($students->isEmpty() || $items->isEmpty())
                <p class="rounded-2xl bg-paper-50 px-8 py-12 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('The gradebook appears once the course has students and at least one grade item.') }}</p>
            @else
                <form method="POST" action="{{ route('lms.grading.scores', $course) }}">
                    @csrf
                    <div class="overflow-x-auto rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-dust">
                                    <th class="sticky start-0 bg-paper-50 px-4 py-3 text-start font-medium dark:bg-ink-800">{{ __('Student') }}</th>
                                    @foreach ($items as $item)
                                        <th class="min-w-28 px-3 py-3 text-start font-medium">
                                            <span class="block max-w-36 truncate text-ink dark:text-paper">{{ $item->name }}</span>
                                            <span class="scm-label" dir="ltr">/ {{ $fmt($item->max_score) }} · {{ $fmt($item->weight_percent) }}%</span>
                                        </th>
                                    @endforeach
                                    <th class="px-4 py-3 text-start font-medium">{{ __('Course grade') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($students as $student)
                                    <tr class="border-t border-paper-200 dark:border-ink-700">
                                        <th class="sticky start-0 bg-paper-50 px-4 py-2 text-start font-medium dark:bg-ink-800"><x-lms.student-name :student="$student" /></th>
                                        @foreach ($items as $item)
                                            @php($entry = $entries->get($student->id)?->get($item->id))
                                            <td class="px-3 py-2">
                                                <span class="flex items-center gap-1.5">
                                                    <input type="number" name="scores[{{ $item->id }}][{{ $student->id }}]" value="{{ $entry?->score !== null ? $fmt($entry->score) : '' }}" min="0" max="{{ $item->max_score }}" step="0.01" dir="ltr" class="{{ $input }} w-20" aria-label="{{ $student->name }} · {{ $item->name }}">
                                                    @if ($entry && $entry->score !== null && ! $entry->isReleased())
                                                        <span class="size-2 shrink-0 rounded-full bg-signal" title="{{ __('Not released yet') }}"></span>
                                                    @endif
                                                </span>
                                            </td>
                                        @endforeach
                                        <td class="px-4 py-2 font-display font-semibold" dir="ltr">{{ $standings[$student->id]['percent'] !== null ? $fmt($standings[$student->id]['percent']).'%' : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <button type="submit" name="action" value="save" class="scm-btn-primary">{{ __('Save scores') }}</button>
                        <button type="submit" name="action" value="release" class="scm-btn-ghost" onclick="return confirm(@js(__('Release every saved grade in this course to the students?')))">{{ __('Save and release all grades') }}</button>
                    </div>
                </form>
            @endif
        </section>
    </div>
@endsection
