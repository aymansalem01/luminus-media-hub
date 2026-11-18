{{-- The project's sections, in the desktop app's order. Used by the workspace and the editor pages. --}}
@php
    $groups = [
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
    $ready = \App\Http\Controllers\Atheer\ProjectController::SECTIONS;
@endphp
<nav aria-label="{{ __('Project sections') }}">
    @foreach ($groups as $group => $items)
        <p class="scm-label px-3 pb-2 pt-3 text-dust-light">{{ $group }}</p>
        @foreach ($items as [$slug, $label, $icon])
            @if (in_array($slug, $ready, true))
                <a href="{{ route('atheer.section', [$project, $slug]) }}" @class(['flex items-center gap-3 rounded-xl px-3 py-2 text-sm', 'bg-white/15 text-paper' => ($current ?? null) === $slug, 'text-paper/85 hover:bg-white/10' => ($current ?? null) !== $slug]) @if (($current ?? null) === $slug) aria-current="page" @endif>
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                    <span class="flex-1">{{ $label }}</span>
                </a>
            @else
                <span class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm text-dust" title="{{ __('Coming soon') }}">
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                    <span class="flex-1">{{ $label }}</span>
                    <span class="text-[10px]">{{ __('Soon') }}</span>
                </span>
            @endif
        @endforeach
    @endforeach
</nav>
