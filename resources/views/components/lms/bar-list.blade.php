@props(['title', 'rows', 'unit' => null, 'empty' => null])
{{--
    One-series horizontal bars: the label, a bar scaled to the largest value,
    and the number written beside it (so the numbers are the table view and
    nothing depends on colour). Hover shows the value and its share.
--}}
@php
    $max = max(1, (int) collect($rows)->max('value'));
    $total = max(1, (int) collect($rows)->sum('value'));
@endphp
<section class="rounded-2xl bg-paper-50 p-6 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
    <h2 class="font-display text-lg font-semibold">{{ $title }}</h2>
    @if (collect($rows)->isEmpty())
        <p class="mt-4 text-sm text-dust">{{ $empty ?? __('Nothing to show yet.') }}</p>
    @else
        <ul class="mt-4 space-y-3">
            @foreach ($rows as $row)
                @php($share = round($row['value'] / $total * 100))
                <li class="group" title="{{ $row['label'] }}: {{ $row['value'] }} ({{ $share }}%)">
                    <div class="flex items-baseline justify-between gap-3 text-sm">
                        @if (! empty($row['url']))
                            <a href="{{ $row['url'] }}" class="min-w-0 truncate hover:underline" dir="auto">{{ $row['label'] }}</a>
                        @else
                            <span class="min-w-0 truncate" dir="auto">{{ $row['label'] }}</span>
                        @endif
                        <span class="shrink-0 font-medium tabular-nums" dir="ltr">{{ $row['value'] }}<span class="ms-1 text-xs font-normal text-dust">{{ $share }}%</span></span>
                    </div>
                    {{-- thin bar from the start edge, rounded at its data end --}}
                    <div class="mt-1.5 h-2 rounded-e-[4px] bg-paper-200 dark:bg-ink-700" aria-hidden="true">
                        <div class="h-2 rounded-e-[4px] bg-signal transition group-hover:bg-signal-600" style="width: {{ max(2, round($row['value'] / $max * 100)) }}%"></div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
