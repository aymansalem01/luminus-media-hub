@extends('layouts.lms')

@section('title', $rubric ? __('Edit rubric') : __('New rubric'))

@php
    $fmt = fn ($number) => rtrim(rtrim(number_format((float) $number, 2, '.', ''), '0'), '.');
    // Starting grid: the saved rubric, or four levels and one criterion as in Brightspace.
    $levels = $rubric?->levels ?? [
        ['id' => '', 'title' => __('Excellent'), 'points' => 100], ['id' => '', 'title' => __('Good'), 'points' => 75],
        ['id' => '', 'title' => __('Fair'), 'points' => 50], ['id' => '', 'title' => __('Poor'), 'points' => 25],
    ];
    $criteria = $rubric?->criteria ?? [['id' => '', 'title' => '', 'description' => '', 'cells' => []]];
    $in = 'block w-full rounded-lg border-0 bg-white px-2 py-1.5 text-xs text-ink ring-1 ring-paper-300 focus:outline-none focus:ring-2 focus:ring-signal dark:bg-ink-900 dark:text-paper dark:ring-ink-600';
@endphp

@section('content')
    <x-lms.header :title="$rubric ? __('Edit rubric') : __('New rubric')" :eyebrow="$course->code" :back="route('lms.rubrics', $course)" :back-label="__('Rubrics')">
        <x-slot:description>{{ __('Levels go across the top, each with its points. Criteria go down the side. Describe what each level looks like in the cells.') }}</x-slot:description>
    </x-lms.header>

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

        <p class="flex flex-wrap items-center gap-3 rounded-xl bg-paper-100 px-4 py-2.5 text-xs text-dust dark:bg-ink-800">
            <span><b id="rb-criteria" class="text-ink dark:text-paper" dir="ltr">0</b> {{ __('criteria') }}</span> ·
            <span><b id="rb-levels" class="text-ink dark:text-paper" dir="ltr">0</b> {{ __('levels') }}</span> ·
            <span>{{ __('Maximum') }} <b id="rb-max" class="text-signal" dir="ltr">0</b> {{ __('pts') }}</span>
        </p>

        <div class="overflow-x-auto rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
            <table id="rubric-builder" class="w-full border-collapse text-sm" data-max-levels="{{ $maxLevels }}" data-max-criteria="{{ $maxCriteria }}">
                <thead>
                    <tr id="rb-head" class="bg-paper-100 align-top dark:bg-ink-700">
                        <th class="w-56 min-w-56 border-e border-paper-200 px-4 py-3 text-start font-medium text-dust dark:border-ink-600">{{ __('Criteria') }}</th>
                        @foreach ($levels as $index => $level)
                            <th data-level="k{{ $index }}" class="min-w-44 border-e border-paper-200 px-3 py-2 dark:border-ink-600">
                                <input type="hidden" name="levels[k{{ $index }}][id]" value="{{ $level['id'] }}">
                                <input type="text" name="levels[k{{ $index }}][title]" value="{{ old("levels.k$index.title", $level['title']) }}" required maxlength="60" class="{{ $in }} font-semibold" placeholder="{{ __('Level name') }}" aria-label="{{ __('Level name') }}">
                                <span class="mt-1.5 flex items-center gap-1.5">
                                    <input type="number" name="levels[k{{ $index }}][points]" value="{{ old("levels.k$index.points", $fmt($level['points'] ?? 0)) }}" required min="0" max="1000" step="0.01" dir="ltr" class="{{ $in }} w-20 font-bold text-signal" aria-label="{{ __('Points') }}" data-level-points>
                                    <span class="text-xs font-normal text-dust">{{ __('pts') }}</span>
                                    <button type="button" data-remove-level class="ms-auto text-xs font-normal text-dust underline hover:text-signal">{{ __('Remove') }}</button>
                                </span>
                            </th>
                        @endforeach
                        <th id="rb-add-level-cell" class="w-12 px-2 py-2">
                            <button type="button" id="rb-add-level" class="flex size-8 items-center justify-center rounded-lg text-lg text-dust hover:bg-signal/10 hover:text-signal" aria-label="{{ __('Add level') }}" title="{{ __('Add level') }}">+</button>
                        </th>
                    </tr>
                </thead>
                <tbody id="rb-body">
                    @foreach ($criteria as $row => $criterion)
                        <tr data-criterion="r{{ $row }}" class="border-t border-paper-200 align-top dark:border-ink-700">
                            <td class="border-e border-paper-200 px-3 py-3 dark:border-ink-700">
                                <input type="hidden" name="criteria[r{{ $row }}][id]" value="{{ $criterion['id'] }}">
                                <input type="text" name="criteria[r{{ $row }}][title]" value="{{ old("criteria.r$row.title", $criterion['title']) }}" required maxlength="255" class="{{ $in }} font-semibold" placeholder="{{ __('Criterion name') }}" aria-label="{{ __('Criterion name') }}">
                                <textarea name="criteria[r{{ $row }}][description]" rows="2" maxlength="1000" class="{{ $in }} mt-1.5" placeholder="{{ __('Description (optional)') }}">{{ old("criteria.r$row.description", $criterion['description'] ?? '') }}</textarea>
                                <button type="button" data-remove-criterion class="mt-1 text-xs text-dust underline hover:text-signal">{{ __('Remove') }}</button>
                            </td>
                            @foreach ($levels as $index => $level)
                                @php($cell = collect($criterion['cells'])->firstWhere('level_id', $level['id']))
                                @php($custom = $cell && (float) $cell['points'] !== (float) ($level['points'] ?? 0) ? $fmt($cell['points']) : '')
                                <td data-level="k{{ $index }}" class="border-e border-paper-200 px-3 py-3 dark:border-ink-700">
                                    <textarea name="criteria[r{{ $row }}][cells][k{{ $index }}]" rows="3" maxlength="1000" class="{{ $in }}" placeholder="{{ __('What this level looks like') }}">{{ old("criteria.r$row.cells.k$index", $cell['description'] ?? '') }}</textarea>
                                    <input type="number" name="criteria[r{{ $row }}][points][k{{ $index }}]" value="{{ old("criteria.r$row.points.k$index", $custom) }}" min="0" max="1000" step="0.01" dir="ltr" class="{{ $in }} mt-1.5 w-24" placeholder="{{ __('Own points') }}" aria-label="{{ __('Own points') }}" data-cell-points>
                                </td>
                            @endforeach
                            <td></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t border-paper-200 dark:border-ink-700">
                        <td colspan="99" class="px-4 py-3">
                            <button type="button" id="rb-add-criterion" class="text-sm text-dust hover:text-signal">+ {{ __('Add criterion row') }}</button>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <p class="text-xs text-dust">{{ __('"Own points" is optional: fill it only when a cell should be worth something different from its level.') }}</p>

        <button type="submit" class="scm-btn-primary !px-8 !py-3">{{ __('Save rubric') }}</button>
    </form>
@endsection

@push('scripts')
    <script>
        // Rubric builder: add and remove level columns and criterion rows.
        // The server rebuilds and validates everything on save.
        (function () {
            const table = document.getElementById('rubric-builder');
            const head = document.getElementById('rb-head');
            const body = document.getElementById('rb-body');
            const addCell = document.getElementById('rb-add-level-cell');
            const maxLevels = Number(table.dataset.maxLevels);
            const maxCriteria = Number(table.dataset.maxCriteria);
            const inputClass = @js($in);
            const text = {
                level: @js(__('Level name')), points: @js(__('Points')), pts: @js(__('pts')), remove: @js(__('Remove')),
                criterion: @js(__('Criterion name')), description: @js(__('Description (optional)')),
                cell: @js(__('What this level looks like')), own: @js(__('Own points')),
            };
            let counter = 0;
            const key = (prefix) => prefix + 'n' + (++counter);
            const levelKeys = () => [...head.querySelectorAll('th[data-level]')].map((th) => th.dataset.level);
            const element = (html) => { const t = document.createElement('template'); t.innerHTML = html.trim(); return t.content.firstElementChild; };

            const cellHtml = (rowKey, levelKey) => `
                <td data-level="${levelKey}" class="border-e border-paper-200 px-3 py-3 dark:border-ink-700">
                    <textarea name="criteria[${rowKey}][cells][${levelKey}]" rows="3" maxlength="1000" class="${inputClass}" placeholder="${text.cell}"></textarea>
                    <input type="number" name="criteria[${rowKey}][points][${levelKey}]" min="0" max="1000" step="0.01" dir="ltr" class="${inputClass} mt-1.5 w-24" placeholder="${text.own}" aria-label="${text.own}" data-cell-points>
                </td>`;

            function refresh() {
                const levels = levelKeys();
                const rows = [...body.querySelectorAll('tr[data-criterion]')];
                const levelPoints = Object.fromEntries(levels.map((k) => [k, Number(head.querySelector(`th[data-level="${k}"] [data-level-points]`).value) || 0]));
                let max = 0;
                rows.forEach((row) => {
                    max += Math.max(0, ...levels.map((k) => {
                        const own = row.querySelector(`td[data-level="${k}"] [data-cell-points]`).value;
                        return own === '' ? levelPoints[k] : Number(own) || 0;
                    }));
                });
                document.getElementById('rb-criteria').textContent = rows.length;
                document.getElementById('rb-levels').textContent = levels.length;
                document.getElementById('rb-max').textContent = Math.round(max * 100) / 100;
                // Never allow the last level or the last criterion to be removed.
                head.querySelectorAll('[data-remove-level]').forEach((b) => b.hidden = levels.length <= 1);
                body.querySelectorAll('[data-remove-criterion]').forEach((b) => b.hidden = rows.length <= 1);
                document.getElementById('rb-add-level').hidden = levels.length >= maxLevels;
                document.getElementById('rb-add-criterion').hidden = rows.length >= maxCriteria;
            }

            document.getElementById('rb-add-level').addEventListener('click', () => {
                const k = key('k');
                head.insertBefore(element(`
                    <th data-level="${k}" class="min-w-44 border-e border-paper-200 px-3 py-2 dark:border-ink-600">
                        <input type="hidden" name="levels[${k}][id]" value="">
                        <input type="text" name="levels[${k}][title]" required maxlength="60" class="${inputClass} font-semibold" placeholder="${text.level}" aria-label="${text.level}">
                        <span class="mt-1.5 flex items-center gap-1.5">
                            <input type="number" name="levels[${k}][points]" value="0" required min="0" max="1000" step="0.01" dir="ltr" class="${inputClass} w-20 font-bold text-signal" aria-label="${text.points}" data-level-points>
                            <span class="text-xs font-normal text-dust">${text.pts}</span>
                            <button type="button" data-remove-level class="ms-auto text-xs font-normal text-dust underline hover:text-signal">${text.remove}</button>
                        </span>
                    </th>`), addCell);
                body.querySelectorAll('tr[data-criterion]').forEach((row) => {
                    const wrapper = document.createElement('tbody');
                    wrapper.innerHTML = '<tr>' + cellHtml(row.dataset.criterion, k) + '</tr>';
                    row.insertBefore(wrapper.querySelector('td'), row.lastElementChild);
                });
                refresh();
            });

            document.getElementById('rb-add-criterion').addEventListener('click', () => {
                const r = key('r');
                const wrapper = document.createElement('tbody');
                wrapper.innerHTML = `
                    <tr data-criterion="${r}" class="border-t border-paper-200 align-top dark:border-ink-700">
                        <td class="border-e border-paper-200 px-3 py-3 dark:border-ink-700">
                            <input type="hidden" name="criteria[${r}][id]" value="">
                            <input type="text" name="criteria[${r}][title]" required maxlength="255" class="${inputClass} font-semibold" placeholder="${text.criterion}" aria-label="${text.criterion}">
                            <textarea name="criteria[${r}][description]" rows="2" maxlength="1000" class="${inputClass} mt-1.5" placeholder="${text.description}"></textarea>
                            <button type="button" data-remove-criterion class="mt-1 text-xs text-dust underline hover:text-signal">${text.remove}</button>
                        </td>
                        ${levelKeys().map((k) => cellHtml(r, k)).join('')}
                        <td></td>
                    </tr>`;
                body.appendChild(wrapper.querySelector('tr'));
                refresh();
            });

            table.addEventListener('click', (event) => {
                const removeLevel = event.target.closest('[data-remove-level]');
                const removeCriterion = event.target.closest('[data-remove-criterion]');
                if (removeLevel) {
                    const k = removeLevel.closest('th').dataset.level;
                    table.querySelectorAll(`[data-level="${k}"]`).forEach((cell) => cell.remove());
                    refresh();
                } else if (removeCriterion) {
                    removeCriterion.closest('tr').remove();
                    refresh();
                }
            });

            table.addEventListener('input', refresh);
            refresh();
        })();
    </script>
@endpush
