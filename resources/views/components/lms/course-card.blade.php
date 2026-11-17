@props(['course'])

<a href="{{ route('lms.course', $course) }}" class="group relative flex h-full flex-col overflow-hidden rounded-2xl bg-paper-50 ring-1 ring-paper-200 transition hover:ring-signal dark:bg-ink-800 dark:ring-ink-700">
    <div class="relative flex h-36 items-center justify-center overflow-hidden bg-ink">
        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_30%_20%,rgba(255,75,43,0.45),transparent_60%)]" aria-hidden="true"></div>
        <svg class="relative size-10 text-paper/20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M4 5a2 2 0 012-2h13v16H6a2 2 0 00-2 2zM4 19V5M8 7h7"/></svg>
        <span class="scm-label absolute start-3 top-3 rounded bg-black/50 px-2 py-1 text-paper" dir="ltr">{{ $course->code }}</span>
        @if ($course->intake || $course->semester)
            <span class="absolute bottom-3 start-3 rounded-full bg-signal px-3 py-1 text-xs font-medium text-white" dir="ltr">{{ collect([$course->intake, $course->semester?->code])->filter()->join(' · ') }}</span>
        @endif
        @unless ($course->isPublished())
            <span class="absolute end-3 top-3 rounded-full bg-paper px-3 py-1 text-xs text-ink">{{ __('Draft') }}</span>
        @endunless
    </div>
    <div class="flex flex-1 flex-col gap-2 p-4">
        <span @class(['scm-label w-fit rounded-full border px-2 py-0.5', 'border-amber-400/60 text-amber-500' => $course->requirement !== 'program', 'border-signal/40 text-signal' => $course->requirement === 'program'])>{{ $course->requirementLabel() }}@if ($course->credit_hours) · <span dir="ltr">{{ trans_choice('{0} 0 credit hours|{1} 1 credit hour|[2,*] :count credit hours', $course->credit_hours, ['count' => $course->credit_hours]) }}</span>@endif</span>
        <h3 class="line-clamp-2 font-display text-lg font-semibold leading-snug" dir="{{ $course->translatedDirection('title') }}">{{ $course->translated('title') }}</h3>
        <p class="mt-auto border-t border-paper-200 pt-2 text-xs text-dust dark:border-ink-700">
            {{ $course->instructors->pluck('name')->join('، ') ?: __('Instructor') }}
        </p>
    </div>
</a>
