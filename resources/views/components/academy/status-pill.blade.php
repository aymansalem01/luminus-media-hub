@props(['status'])

@if ($status === \App\Models\Course::STATUS_PUBLISHED)
    <span {{ $attributes->class('inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:text-emerald-400') }}>
        <span class="size-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>{{ __('Published') }}
    </span>
@else
    <span {{ $attributes->class('inline-flex items-center gap-1.5 rounded-full bg-paper-200 px-2.5 py-1 text-xs font-medium text-dust dark:bg-ink-700') }}>
        <span class="size-1.5 rounded-full bg-dust" aria-hidden="true"></span>{{ __('Draft') }}
    </span>
@endif
