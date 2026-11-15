@extends('layouts.lms')

@section('title', $rubric ? __('Edit rubric') : __('New rubric'))

@section('content')
    <x-lms.header :title="$rubric ? __('Edit rubric') : __('New rubric')" :eyebrow="$course->code" :back="route('lms.rubrics', $course)" :back-label="__('Rubrics')">
        <x-slot:description>{{ __('Levels go across the top, criteria down the side. Leave a level column or a criterion row empty to leave it out.') }}</x-slot:description>
    </x-lms.header>

    @php
        // Existing values by position: level "l2" is column 1, criterion "c3" is row 2.
        $levelTitles = [];
        $rows = [];
        foreach ($rubric?->levels ?? [] as $level) {
            $levelTitles[(int) substr($level['id'], 1) - 1] = $level['title'];
        }
        foreach ($rubric?->criteria ?? [] as $criterion) {
            $row = ['title' => $criterion['title'], 'points' => [], 'desc' => []];
            foreach ($criterion['cells'] as $cell) {
                $column = (int) substr($cell['level_id'], 1) - 1;
                $row['points'][$column] = rtrim(rtrim(number_format($cell['points'], 2, '.', ''), '0'), '.');
                $row['desc'][$column] = $cell['description'];
            }
            $rows[(int) substr($criterion['id'], 1) - 1] = $row;
        }
        $defaults = [__('Excellent'), __('Good'), __('Fair'), __('Needs work')];
        $input = 'block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-ink ring-1 ring-paper-300 focus:outline-none focus:ring-2 focus:ring-signal dark:bg-ink-900 dark:text-paper dark:ring-ink-600';
    @endphp

    <form method="POST" class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8" action="{{ $rubric ? route('lms.rubrics.update', [$course, $rubric]) : route('lms.rubrics.store', $course) }}">
        @csrf
        @if ($rubric) @method('PUT') @endif

        @if ($errors->any())
            <div role="alert" class="rounded-2xl bg-signal/10 px-5 py-4 text-sm text-signal-600">{{ $errors->first() }}</div>
        @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <x-academy.field name="title" :label="__('Title')" :value="$rubric?->title" required maxlength="255" />
            <x-academy.field name="description" :label="__('Description')" :value="$rubric?->description" maxlength="2000" />
        </div>

        <div class="overflow-x-auto rounded-2xl bg-paper-50 p-4 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
            <table class="w-full min-w-[900px] border-separate border-spacing-2 text-sm">
                <thead>
                    <tr>
                        <th class="w-52 text-start font-medium text-dust">{{ __('Criterion') }}</th>
                        @for ($column = 0; $column < $levelCount; $column++)
                            <th>
                                <input type="text" name="levels[{{ $column }}]" maxlength="60" class="{{ $input }} font-semibold" aria-label="{{ __('Level') }} {{ $column + 1 }}"
                                    value="{{ old("levels.$column", $rubric ? ($levelTitles[$column] ?? '') : $defaults[$column]) }}">
                            </th>
                        @endfor
                    </tr>
                </thead>
                <tbody>
                    @for ($row = 0; $row < $criteriaCount; $row++)
                        <tr class="align-top">
                            <td>
                                <input type="text" name="criteria[{{ $row }}][title]" maxlength="255" class="{{ $input }}" placeholder="{{ __('Criterion') }} {{ $row + 1 }}"
                                    value="{{ old("criteria.$row.title", $rows[$row]['title'] ?? '') }}">
                            </td>
                            @for ($column = 0; $column < $levelCount; $column++)
                                <td class="space-y-1">
                                    <input type="number" name="criteria[{{ $row }}][points][{{ $column }}]" min="0" max="1000" step="0.01" dir="ltr" class="{{ $input }}" placeholder="{{ __('Points') }}"
                                        value="{{ old("criteria.$row.points.$column", $rows[$row]['points'][$column] ?? '') }}">
                                    <textarea name="criteria[{{ $row }}][desc][{{ $column }}]" rows="2" maxlength="500" class="{{ $input }}" placeholder="{{ __('What this level looks like') }}">{{ old("criteria.$row.desc.$column", $rows[$row]['desc'][$column] ?? '') }}</textarea>
                                </td>
                            @endfor
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>

        <button type="submit" class="scm-btn-primary !px-8 !py-3">{{ __('Save rubric') }}</button>
    </form>
@endsection
