<a href="{{ route('atheer.project', $project) }}" class="group flex flex-col overflow-hidden rounded-2xl bg-paper-50 ring-1 ring-paper-200 transition hover:ring-signal dark:bg-ink-800 dark:ring-ink-700">
    <div class="relative flex h-28 items-center justify-center bg-ink">
        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_70%_20%,rgba(255,75,43,0.4),transparent_60%)]" aria-hidden="true"></div>
        <svg class="relative size-9 text-paper/25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M4 8h16v12H4zM4 8l3-4h4L8 8m4 0l3-4h4l-3 4"/></svg>
    </div>
    <div class="flex flex-1 flex-col gap-1 p-4">
        <h3 class="line-clamp-2 font-display text-lg font-semibold" dir="auto">{{ $project->title }}</h3>
        @if ($project->genre) <p class="text-sm text-dust" dir="auto">{{ $project->genre }}</p> @endif
        <p class="mt-auto flex flex-wrap items-center justify-between gap-2 border-t border-paper-200 pt-2 text-xs text-dust dark:border-ink-700">
            <span>{{ $badge }}</span>
            <span>{{ __('Edited :time', ['time' => $project->updated_at->diffForHumans()]) }}</span>
        </p>
    </div>
</a>
