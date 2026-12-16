@extends('layouts.lms')

@section('title', $quiz->title)

@php($fmt = fn ($number) => rtrim(rtrim(number_format((float) $number, 2, '.', ''), '0'), '.'))

@section('content')
    <x-lms.header :title="$quiz->title" :eyebrow="$course->code.' - '.__('Quizzes')" :back="route('lms.quizzes', $course)" :back-label="__('Quizzes')" />

    <div class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @include('admin.partials.flash')
        @error('quiz') <p role="alert" class="rounded-2xl bg-signal/10 px-5 py-4 text-sm text-signal-600">{{ $message }}</p> @enderror

        @if (filled($quiz->description))
            <div class="whitespace-pre-line leading-loose" dir="auto">{{ $quiz->description }}</div>
        @endif

        <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            @foreach ([
                [__('Questions'), $quiz->questions_count],
                [__('Points'), $fmt($quiz->totalPoints())],
                [__('Time limit'), $quiz->time_limit_minutes ? $quiz->time_limit_minutes.'\'' : '-'],
                [__('Attempts left'), $attemptsLeft === null ? '∞' : $attemptsLeft],
            ] as [$label, $value])
                <div class="rounded-2xl bg-paper-50 p-4 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <dt class="scm-label text-dust">{{ $label }}</dt>
                    <dd class="mt-1 font-display text-2xl font-semibold" dir="ltr">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($quiz->available_at)
            <p class="scm-label text-dust" dir="ltr">{{ __('Available from') }} {{ $quiz->available_at->format('D j M Y · H:i') }}</p>
        @endif
        @if ($quiz->due_at)
            <p class="scm-label text-dust" dir="ltr">{{ __('Due') }} {{ $quiz->due_at->format('D j M Y · H:i') }}</p>
        @endif

        @if ($isPreview)
            <p class="rounded-2xl bg-paper-50 px-5 py-4 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('Students start the quiz here. In student view you can see the page, but not take the quiz.') }}</p>
        @elseif ($open)
            <a href="{{ route('lms.quizzes.take', [$course, $quiz, $open]) }}" class="scm-btn-primary w-full !py-3">{{ __('Continue your attempt') }}</a>
        @elseif (! $quiz->isAvailable())
            <p class="rounded-2xl bg-paper-50 px-5 py-4 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                {{ __('This quiz is not available yet. It opens at :time.', ['time' => $quiz->available_at->format('D j M Y · H:i')]) }}
            </p>
        @elseif ($attemptsLeft === null || $attemptsLeft > 0)
            <form method="POST" action="{{ route('lms.quizzes.start', [$course, $quiz]) }}"
                @if ($quiz->time_limit_minutes) onsubmit="return confirm(@js(__('The timer starts now and cannot be paused. Start the quiz?')))" @endif>
                @csrf
                <button type="submit" class="scm-btn-primary w-full !py-3">{{ $attempts->isEmpty() ? __('Start quiz') : __('Try again') }}</button>
            </form>
        @else
            <p class="rounded-2xl bg-paper-50 px-5 py-4 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('You have no attempts left for this quiz.') }}</p>
        @endif

        @if ($attempts->where('submitted_at', '!=', null)->isNotEmpty())
            <section>
                <h2 class="scm-label mb-3 text-dust">{{ __('Your attempts') }}</h2>
                <ul class="divide-y divide-paper-200 overflow-hidden rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:divide-ink-700 dark:bg-ink-800 dark:ring-ink-700">
                    @foreach ($attempts->where('submitted_at', '!=', null) as $number => $attempt)
                        <li>
                            <a href="{{ route('lms.quizzes.attempt', [$course, $quiz, $attempt]) }}" class="flex items-center justify-between gap-4 px-5 py-3 transition hover:bg-paper-100 dark:hover:bg-ink-700">
                                <span class="scm-label text-dust" dir="ltr">{{ $attempt->submitted_at->format('D j M · H:i') }}</span>
                                <span class="font-semibold" dir="ltr">{{ $fmt($attempt->score).' / '.$fmt($attempt->max_score) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection