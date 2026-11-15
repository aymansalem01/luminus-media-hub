@props(['label', 'value', 'icon'])

<div class="relative overflow-hidden rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
    <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-signal/15 to-transparent" aria-hidden="true"></div>
    <div class="relative">
        <div class="mb-4 flex items-start justify-between gap-3">
            <p class="scm-label max-w-[130px] leading-tight text-dust">{{ $label }}</p>
            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-signal/15 text-signal">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
            </span>
        </div>
        <p class="font-display text-4xl font-bold leading-none tracking-tight" dir="ltr">{{ $value }}</p>
    </div>
</div>
