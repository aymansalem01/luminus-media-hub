@props(['rubric', 'selected' => [], 'pick' => false])

{{-- A rubric grid. With "pick", each cell is a radio button for grading. --}}
<div class="overflow-x-auto rounded-2xl ring-1 ring-paper-200 dark:ring-ink-700">
    <table class="w-full min-w-[640px] border-collapse text-sm">
        <thead>
            <tr class="bg-paper-100 text-start dark:bg-ink-700">
                <th class="w-48 px-4 py-3 text-start font-medium">{{ __('Criterion') }}</th>
                @foreach ($rubric->levels as $level)
                    <th class="px-4 py-3 text-start font-medium">{{ $level['title'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rubric->criteria as $criterion)
                <tr class="border-t border-paper-200 align-top dark:border-ink-700">
                    <th class="px-4 py-3 text-start font-medium">{{ $criterion['title'] }}</th>
                    @foreach ($criterion['cells'] as $cell)
                        @php($isPicked = ($selected[$criterion['id']] ?? null) === $cell['level_id'])
                        <td @class(['px-4 py-3', 'bg-signal/10' => $isPicked && ! $pick])>
                            @if ($pick)
                                <label class="flex cursor-pointer gap-2">
                                    <input type="radio" name="rubric[{{ $criterion['id'] }}]" value="{{ $cell['level_id'] }}" class="mt-1 accent-signal" @checked($isPicked)>
                                    <span><span class="font-semibold" dir="ltr">{{ rtrim(rtrim(number_format($cell['points'], 2), '0'), '.') }}</span><span class="block text-xs text-dust">{{ $cell['description'] }}</span></span>
                                </label>
                            @else
                                <span class="font-semibold" dir="ltr">{{ rtrim(rtrim(number_format($cell['points'], 2), '0'), '.') }}</span>
                                <span class="block text-xs text-dust">{{ $cell['description'] }}</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
