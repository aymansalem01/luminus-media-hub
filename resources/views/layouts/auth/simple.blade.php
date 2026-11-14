@php($isArabic = app()->getLocale() === 'ar')
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isArabic ? 'rtl' : 'ltr' }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-paper font-body text-ink antialiased dark:bg-ink dark:text-paper">
        <div class="grid min-h-svh lg:grid-cols-[1fr_1.1fr]">
            {{-- Brand side --}}
            <aside class="relative hidden overflow-hidden bg-ink p-10 text-paper lg:flex lg:flex-col lg:justify-between xl:p-14">
                <div class="pointer-events-none absolute -bottom-40 -start-40 size-[560px] rounded-full bg-signal/20 blur-[140px]" aria-hidden="true"></div>

                <a href="{{ route('home') }}" class="relative flex items-center gap-3">
                    <span class="flex items-center gap-1.5 font-display text-2xl font-bold" dir="ltr">
                        SCM<span class="size-2 rounded-full bg-signal" aria-hidden="true"></span>
                    </span>
                    <span class="border-s border-white/15 ps-3 text-xs leading-tight text-dust-light">
                        {{ __('School of Creative Media') }}<br>
                        <span class="text-paper/80">{{ __('Short Courses') }}</span>
                    </span>
                </a>

                <div class="scm-frame relative max-w-md p-8 text-paper/80">
                    <p class="scm-label flex items-center gap-2 text-dust-light" dir="ltr">
                        <span class="size-2 animate-tally rounded-full bg-signal" aria-hidden="true"></span>REC
                    </p>
                    <p class="mt-5 font-display text-4xl font-bold leading-tight text-paper">
                        {{ __('Learn the craft.') }}<br>
                        <span class="text-signal">{{ __('Make the work.') }}</span>
                    </p>
                </div>

                <div class="relative flex items-center justify-between text-xs text-dust">
                    <span>© {{ now()->year }} {{ __('School of Creative Media') }}</span>
                    <span class="font-mono tracking-widest" dir="ltr">ISO 800 · 24 FPS</span>
                </div>
            </aside>

            {{-- Form side --}}
            <main class="flex flex-col">
                <div class="flex items-center justify-between p-6">
                    <a href="{{ route('home') }}" class="flex items-center gap-1.5 font-display text-xl font-bold lg:invisible" dir="ltr">
                        SCM<span class="size-2 rounded-full bg-signal" aria-hidden="true"></span>
                    </a>
                    <a href="{{ route('locale.switch', $isArabic ? 'en' : 'ar') }}" lang="{{ $isArabic ? 'en' : 'ar' }}" class="rounded-full px-3 py-2 text-sm text-dust hover:bg-paper-200 hover:text-ink dark:hover:bg-ink-800 dark:hover:text-paper">
                        {{ $isArabic ? 'English' : 'العربية' }}
                    </a>
                </div>

                <div class="flex flex-1 items-center justify-center px-6 pb-16">
                    <div class="flex w-full max-w-sm flex-col gap-6">
                        {{ $slot }}
                    </div>
                </div>
            </main>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
