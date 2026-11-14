@props(['title' => null, 'description' => null])

<section {{ $attributes->class('rounded-3xl bg-paper-50 p-6 ring-1 ring-paper-200 sm:p-8 dark:bg-ink-800 dark:ring-ink-700') }}>
    @if ($title)
        <header class="mb-6">
            <h2 class="font-display text-lg font-semibold">{{ $title }}</h2>
            @if ($description)
                <p class="mt-1 text-sm text-dust">{{ $description }}</p>
            @endif
        </header>
    @endif

    {{ $slot }}
</section>
