@props(['rubric', 'selected' => [], 'pick' => false])

@php($fmt = fn ($number) => rtrim(rtrim(number_format((float) $number, 2, '.', ''), '0'), '.'))

{{-- A Brightspace-style rubric grid. With "pick", a whole cell is clickable to choose that level. --}}
<div class="overflow-x-auto rounded-2xl ring-1 ring-paper-200 dark:ring-ink-700" @if ($pick) data-rubric data-max="{{ $rubric->maxPoints() }}" @endif>
    <table class="w-full border-collapse text-sm" style="min-width: {{ count($rubric->levels) * 170 + 220 }}px">
        <thead>
            <tr class="bg-paper-100 dark:bg-ink-700">
                <th class="w-52 border-e border-paper-200 px-4 py-3 text-start font-medium text-dust dark:border-ink-600">{{ __('Criteria') }}</th>
                @foreach ($rubric->levels as $level)
                    <th class="border-e border-paper-200 px-4 py-3 text-start last:border-e-0 dark:border-ink-600">
                        <span class="block font-semibold">{{ $level['title'] }}</span>
                        <span class="scm-label text-signal" dir="ltr">{{ $fmt($level['points'] ?? 0) }} {{ __('pts') }}</span>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rubric->criteria as $criterion)
                <tr class="border-t border-paper-200 align-top dark:border-ink-700">
                    <th class="border-e border-paper-200 px-4 py-3 text-start dark:border-ink-700">
                        <span class="block font-semibold">{{ $criterion['title'] }}</span>
                        @if (filled($criterion['description'] ?? null))
                            <span class="mt-1 block text-xs font-normal text-dust">{{ $criterion['description'] }}</span>
                        @endif
                    </th>
                    @foreach ($criterion['cells'] as $cell)
                        @php($isPicked = ($selected[$criterion['id']] ?? null) === $cell['level_id'])
                        @php($levelPoints = collect($rubric->levels)->firstWhere('id', $cell['level_id'])['points'] ?? null)
                        <td class="border-e border-paper-200 p-0 last:border-e-0 dark:border-ink-700">
                            @if ($pick)
                                <label class="block h-full cursor-pointer px-4 py-3 transition hover:bg-signal/5 has-[:checked]:bg-signal/15 has-[:checked]:ring-2 has-[:checked]:ring-inset has-[:checked]:ring-signal">
                                    <input type="radio" class="sr-only" name="rubric[{{ $criterion['id'] }}]" value="{{ $cell['level_id'] }}" data-points="{{ $cell['points'] }}" data-criterion="{{ $criterion['title'] }}" @checked($isPicked)>
                                    @if ((float) $cell['points'] !== (float) $levelPoints) <span class="scm-label mb-1 block text-signal" dir="ltr">{{ $fmt($cell['points']) }} {{ __('pts') }}</span> @endif
                                    <span class="block text-xs leading-relaxed text-dust">{{ $cell['description'] ?: '—' }}</span>
                                </label>
                            @else
                                <div @class(['h-full px-4 py-3', 'bg-signal/15 ring-2 ring-inset ring-signal' => $isPicked])>
                                    @if ((float) $cell['points'] !== (float) $levelPoints) <span class="scm-label mb-1 block text-signal" dir="ltr">{{ $fmt($cell['points']) }} {{ __('pts') }}</span> @endif
                                    <span class="block text-xs leading-relaxed text-dust">{{ $cell['description'] ?: '—' }}</span>
                                </div>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
