@extends('layouts.academy')

@section('title', $project->title.' · '.__('ATHEER'))

@php
    // The desktop app's sections, in its own order. They move to the web one by one.
    $sections = [
        __('Workspace') => [
            ['screenplay', __('Screenplay'), 'M7 3h7l4 4v14H7zM14 3v4h4M10 12h5M10 16h5'],
            ['schedule', __('Schedule'), 'M4 6h16v15H4zM4 10h16M8 3v4M16 3v4'],
            ['budget', __('Budget'), 'M12 3v18M16 7H10a3 3 0 000 6h4a3 3 0 010 6H8'],
        ],
        __('Production') => [
            ['crew', __('Crew'), 'M16 19v-1a4 4 0 00-4-4H7a4 4 0 00-4 4v1M9.5 10a3.5 3.5 0 100-7 3.5 3.5 0 000 7zM21 19v-1a4 4 0 00-3-3.9'],
            ['characters', __('Characters'), 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0'],
            ['shots', __('Shot list'), 'M15 10l5-3v10l-5-3zM3 6h12v12H3z'],
            ['storyboard', __('Storyboard'), 'M3 5h8v6H3zM13 5h8v6h-8zM3 13h8v6H3zM13 13h8v6h-8z'],
            ['callsheets', __('Call sheets'), 'M9 4h6l1 2h3v15H5V6h3zM9 12h6M9 16h6'],
            ['scratchpad', __('Scratchpad'), 'M4 20l4-1 11-11-3-3L5 16zM14 6l3 3'],
        ],
    ];
@endphp

@section('content')
    @include('atheer.partials.project-bar')

    <div class="mx-auto grid max-w-7xl gap-6 px-4 py-8 sm:px-6 lg:grid-cols-[240px_minmax(0,1fr)] lg:px-8">
        <aside class="rounded-2xl bg-ink p-3 text-paper">
            @foreach ($sections as $group => $items)
                <p class="scm-label px-3 pb-2 pt-3 text-dust-light">{{ $group }}</p>
                @foreach ($items as [$slug, $label, $icon])
                    <a @if (in_array($slug, \App\Http\Controllers\Atheer\ProjectController::SECTIONS, true)) href="{{ route('atheer.section', [$project, $slug]) }}" @endif @class(['flex items-center gap-3 rounded-xl px-3 py-2 text-sm', 'bg-white/10 hover:bg-white/20' => $slug === 'screenplay', 'text-dust-light' => $slug !== 'screenplay'])>
                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                        <span class="flex-1">{{ $label }}</span>
                    </a>
                @endforeach
            @endforeach
        </aside>

        <section class="space-y-6">
            <div class="rounded-3xl bg-paper-50 p-8 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                <p class="scm-label text-signal">{{ __('Screenplay') }}</p>
                <h2 class="mt-2 font-display text-2xl font-semibold">{{ __('The editors are moving to the web') }}</h2>
                <p class="mt-3 max-w-2xl leading-relaxed text-dust">{{ __('Each section of the desktop app opens here, starting with the Screenplay. Your project, its sharing and its access rules are already in place.') }}</p>
            </div>

            @if ($canManage)
                <x-academy.panel :title="__('Project details')">
                    <form method="POST" action="{{ route('atheer.update', $project) }}" class="grid gap-4 sm:grid-cols-2">
                        @csrf @method('PUT')
                        <x-academy.field name="title" :label="__('Title')" :value="$project->title" required maxlength="255" dir="auto" :live="false" />
                        <x-academy.field name="genre" :label="__('Genre')" :value="$project->genre" maxlength="100" dir="auto" :live="false" />
                        <x-academy.field name="logline" type="textarea" rows="2" :label="__('Logline')" :value="$project->logline" dir="auto" :live="false" class="sm:col-span-2" />
                        <div class="sm:col-span-2"><button type="submit" class="scm-btn-primary">{{ __('Save') }}</button></div>
                    </form>
                </x-academy.panel>

                <details class="rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <summary class="cursor-pointer text-sm text-dust">{{ __('Delete this project') }}</summary>
                    <form method="POST" action="{{ route('atheer.destroy', $project) }}" class="mt-4 flex flex-wrap items-end gap-3">
                        @csrf @method('DELETE')
                        <x-academy.field name="confirm_title" :label="__('Type the project title to confirm')" required dir="auto" :live="false" class="w-72" />
                        <button type="submit" class="rounded-full bg-signal px-5 py-2.5 text-sm font-medium text-white">{{ __('Delete for good') }}</button>
                    </form>
                    <p class="mt-2 text-xs text-dust">{{ __('Everything in it is deleted for everyone it is shared with. This cannot be undone.') }}</p>
                </details>
            @elseif ($project->owner_id !== auth()->id())
                <p class="text-sm text-dust">{{ __('Owner: :name', ['name' => $project->owner->name]) }}</p>
            @endif
        </section>
    </div>
@endsection
