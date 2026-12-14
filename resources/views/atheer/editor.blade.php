@php($isArabic = app()->getLocale() === 'ar')
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isArabic ? 'rtl' : 'ltr' }}" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $project->title }} · {{ __('ATHEER') }}</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="stylesheet" href="/atheer-assets/fonts/fonts.css">
    @php($viteUrl = file_exists(public_path('hot')) ? trim(file_get_contents(public_path('hot'))) : null)
    @if ($viteUrl)
        <script type="module">
            import { injectIntoGlobalHook } from "{{ $viteUrl }}/@react-refresh";
            injectIntoGlobalHook(window);
            window.$RefreshReg$ = () => {};
            window.$RefreshSig$ = () => (type) => type;
        </script>
    @endif
    @vite(['resources/css/app.css', 'resources/js/atheer/main.tsx'])
</head>
<body class="flex h-screen flex-col overflow-hidden bg-ink text-paper">
    <header class="flex h-12 shrink-0 items-center gap-4 border-b border-white/10 px-4">
        <a href="{{ route('home') }}" class="flex items-center gap-1.5 font-display font-bold" dir="ltr">LUMINUS<span class="size-2 rounded-full bg-signal"></span></a>
        <a href="{{ route('atheer.project', $project) }}" class="text-sm text-dust-light hover:text-paper">{{ __('ATHEER') }}</a>
        <span class="min-w-0 flex-1 truncate font-medium" dir="auto">{{ $project->title }}</span>
        <span class="rounded-full bg-signal/15 px-3 py-0.5 text-xs text-signal">{{ $role }}</span>
        @unless ($canEdit) <span class="rounded-full bg-white/10 px-3 py-0.5 text-xs">{{ __('Read-only') }}</span> @endunless
        <a href="{{ route('atheer.sharing', $project) }}" class="text-sm text-dust-light hover:text-paper">{{ __('Sharing') }}</a>
    </header>
    <div class="flex min-h-0 flex-1">
        <aside class="hidden w-52 shrink-0 overflow-y-auto border-e border-white/10 p-2 md:block">
            @include('atheer.partials.section-nav', ['current' => $section])
        </aside>
        <main id="atheer-root" class="min-h-0 min-w-0 flex-1" data-section="{{ $section }}" data-boot="{{ json_encode($boot) }}"></main>
    </div>
</body>
</html>
