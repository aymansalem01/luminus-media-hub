@props([
    'title',
    'eyebrow' => null,
    'back' => null,
    'backLabel' => null,
])

<div class="border-b border-paper-200 bg-paper-50 dark:border-ink-700 dark:bg-ink-900">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        @if ($back)
            <a href="{{ $back }}" class="inline-flex items-center gap-2 text-sm text-dust hover:text-ink dark:hover:text-paper">
                <svg class="size-4 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5m6 6l-6-6 6-6"/></svg>
                {{ $backLabel }}
            </a>
        @endif

        <div @class(['flex flex-wrap items-end justify-between gap-6', 'mt-5' => $back])>
            <div class="min-w-0">
                @if ($eyebrow)
                    <p class="scm-label text-signal">{{ $eyebrow }}</p>
                @endif
                <h1 class="mt-2 font-display text-3xl font-bold tracking-tight sm:text-4xl">{{ $title }}</h1>
                @isset($description)
                    <p class="mt-3 max-w-2xl leading-relaxed text-dust">{{ $description }}</p>
                @endisset
            </div>

            @isset($actions)
                <div class="flex flex-wrap items-center gap-3">{{ $actions }}</div>
            @endisset
        </div>
    </div>
</div>
