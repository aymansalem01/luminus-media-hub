{{-- The project's title bar, shared by the workspace and the sharing page. --}}
<div class="border-b border-paper-200 bg-paper-50 dark:border-ink-700 dark:bg-ink-900">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-4 gap-y-2 px-4 py-4 sm:px-6 lg:px-8">
        <a href="{{ route('atheer.index') }}" class="inline-flex items-center gap-2 text-sm text-dust hover:text-ink dark:hover:text-paper">
            <svg class="size-4 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5m6 6l-6-6 6-6"/></svg>
            {{ __('ATHEER') }}
        </a>
        <h1 class="min-w-0 flex-1 truncate font-display text-xl font-bold" dir="auto">{{ $project->title }}</h1>
        <span class="rounded-full bg-signal/10 px-3 py-1 text-xs font-medium text-signal">{{ $role }}</span>
        @unless ($canEdit ?? false)
            <span class="rounded-full bg-paper-200 px-3 py-1 text-xs dark:bg-ink-700">{{ __('Read-only') }}</span>
        @endunless
        <nav class="flex gap-1 text-sm">
            <a href="{{ route('atheer.project', $project) }}" @class(['rounded-full px-3 py-1.5', 'bg-ink text-paper dark:bg-paper dark:text-ink' => request()->routeIs('atheer.project'), 'hover:bg-paper-200 dark:hover:bg-ink-700' => ! request()->routeIs('atheer.project')])>{{ __('Workspace') }}</a>
            <a href="{{ route('atheer.sharing', $project) }}" @class(['rounded-full px-3 py-1.5', 'bg-ink text-paper dark:bg-paper dark:text-ink' => request()->routeIs('atheer.sharing'), 'hover:bg-paper-200 dark:hover:bg-ink-700' => ! request()->routeIs('atheer.sharing')])>{{ __('Sharing') }} <span class="text-dust" dir="ltr">{{ $project->members->count() }}</span></a>
        </nav>
    </div>
</div>
