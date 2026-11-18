{{--
    Light / dark switch. Uses the same setting as Settings → Appearance
    (stored in this browser), so both always agree.
--}}
<button type="button" {{ $attributes->class('flex size-9 items-center justify-center rounded-full text-dust-light transition hover:bg-white/10 hover:text-paper') }}
    onclick="window.Flux.applyAppearance(document.documentElement.classList.contains('dark') ? 'light' : 'dark')"
    title="{{ __('Light or dark') }}" aria-label="{{ __('Switch between light and dark') }}">
    {{-- Moon in light mode, sun in dark mode --}}
    <svg class="size-5 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" aria-hidden="true"><path d="M21 13A9 9 0 1111 3a7 7 0 0010 10z"/></svg>
    <svg class="hidden size-5 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
</button>
