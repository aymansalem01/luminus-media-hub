@props(['course'])

@php
    $categories = \App\Models\Course::categories();
    $formats = \App\Models\Course::formats();
    $categoryIndex = str_pad((string) (array_search($course->category, array_keys($categories), true) + 1), 2, '0', STR_PAD_LEFT);

    // Each discipline gets its own light angle on the cover.
    $glow = [
        'filmmaking' => 'from-signal/40',
        'ai' => 'from-sky-400/30',
        'design' => 'from-amber-300/30',
        'games' => 'from-violet-400/30',
        'audio' => 'from-emerald-400/25',
        'professional' => 'from-paper/20',
    ][$course->category] ?? 'from-paper/20';
@endphp

<article {{ $attributes->class('group relative flex flex-col overflow-hidden rounded-3xl bg-paper-50 ring-1 ring-paper-200 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-ink/5 dark:bg-ink-800 dark:ring-ink-700') }}>
    <div class="relative aspect-[16/10] overflow-hidden bg-ink text-paper">
        <div class="absolute inset-0 bg-gradient-to-br {{ $glow }} via-transparent to-transparent opacity-80 transition duration-500 group-hover:opacity-100" aria-hidden="true"></div>
        <div class="absolute inset-0 opacity-[0.07] [background-image:repeating-linear-gradient(0deg,currentColor_0_1px,transparent_1px_4px)]" aria-hidden="true"></div>

        <div class="absolute inset-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <span class="scm-label text-paper/70" dir="ltr">{{ $categoryIndex }} — {{ strtoupper($categories[$course->category] ?? $course->category) }}</span>
                @if ($course->format === 'live')
                    <span class="flex items-center gap-1.5 rounded-full bg-signal px-2.5 py-1 text-[11px] font-medium text-white">
                        <span class="size-1.5 animate-tally rounded-full bg-white" aria-hidden="true"></span>{{ __('Live') }}
                    </span>
                @endif
            </div>
            <span class="font-display text-7xl font-bold leading-none text-paper/10 transition group-hover:text-paper/20" dir="ltr" aria-hidden="true">{{ $categoryIndex }}</span>
        </div>
    </div>

    <div class="flex flex-1 flex-col p-6">
        <p class="text-xs text-dust">
            {{ __($categories[$course->category] ?? $course->category) }}
            <span aria-hidden="true">·</span>
            {{ __($formats[$course->format] ?? $course->format) }}
        </p>

        <h3 class="mt-2 font-display text-lg font-semibold leading-snug" dir="{{ $course->translatedDirection('title') }}">
            <a href="{{ route('academy.course', $course) }}" class="after:absolute after:inset-0 focus-visible:outline-none">
                {{ $course->translated('title') }}
            </a>
        </h3>

        <div class="mt-auto flex items-center justify-between pt-6">
            <span class="font-display text-lg font-semibold" dir="ltr">
                @if ($course->price_cents === 0)
                    {{ __('Free') }}
                @else
                    ${{ number_format($course->price_cents / 100, $course->price_cents % 100 === 0 ? 0 : 2) }}
                @endif
            </span>
            <span class="flex size-9 items-center justify-center rounded-full bg-ink text-paper transition group-hover:bg-signal dark:bg-paper dark:text-ink dark:group-hover:bg-signal dark:group-hover:text-white" aria-hidden="true">
                <svg class="size-4 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </span>
        </div>
    </div>
</article>
