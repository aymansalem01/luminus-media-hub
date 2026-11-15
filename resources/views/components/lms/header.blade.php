@props(['title', 'eyebrow' => null, 'back' => null, 'backLabel' => null])

<div class="border-b border-paper-200 dark:border-ink-700">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if ($back)
            <a href="{{ $back }}" class="mb-4 inline-flex items-center gap-2 text-sm text-dust hover:text-ink dark:hover:text-paper">
                <svg class="size-4 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5m6 6l-6-6 6-6"/></svg>
                {{ $backLabel }}
            </a>
        @endif
        <div class="flex flex-wrap items-start justify-between gap-6">
            <div class="min-w-0">
                @if ($eyebrow)
                    <p class="scm-label flex items-center gap-2 text-signal"><span class="inline-block h-px w-8 bg-signal" aria-hidden="true"></span>{{ $eyebrow }}</p>
                @endif
                <h1 class="mt-2 font-display text-3xl font-bold leading-tight tracking-tight">{{ $title }}</h1>
                @isset($description)
                    <div class="mt-2 max-w-2xl leading-relaxed text-dust">{{ $description }}</div>
                @endisset
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-3">{{ $actions }}</div>
            @endisset
        </div>
        {{ $slot }}
    </div>
</div>
