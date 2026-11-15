@extends('layouts.lms')

@section('title', $quiz->title)

@php
    $fmt = fn ($number) => rtrim(rtrim(number_format((float) $number, 2, '.', ''), '0'), '.');
    $input = 'block w-full rounded-xl border-0 bg-white px-4 py-3 text-ink ring-1 ring-paper-300 focus:outline-none focus:ring-2 focus:ring-signal dark:bg-ink-900 dark:text-paper dark:ring-ink-600';
@endphp

@section('content')
    <div class="sticky top-14 z-20 border-b border-paper-200 bg-paper/95 backdrop-blur dark:border-ink-700 dark:bg-ink/95 lg:top-0">
        <div class="mx-auto flex max-w-3xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <h1 class="truncate font-display text-xl font-bold">{{ $quiz->title }}</h1>
            @if ($deadline)
                <p class="scm-label rounded-full bg-ink px-4 py-2 text-paper dark:bg-paper dark:text-ink" aria-live="polite">
                    {{ __('Time left') }} <span id="quiz-timer" dir="ltr" data-deadline="{{ $deadline->getTimestamp() }}">--:--</span>
                </p>
            @endif
        </div>
    </div>

    <form id="quiz-form" method="POST" action="{{ route('lms.quizzes.submit', [$course, $quiz, $attempt]) }}" class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @csrf

        @foreach ($quiz->questions as $number => $question)
            <fieldset class="rounded-2xl bg-paper-50 p-6 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                <legend class="scm-label float-start mb-3 w-full text-dust"><span dir="ltr">{{ $number + 1 }} / {{ $quiz->questions->count() }}</span> · <span dir="ltr">{{ $fmt($question->points) }} {{ __('pts') }}</span></legend>
                <p class="clear-both whitespace-pre-line text-lg font-medium leading-relaxed" dir="auto">{{ $question->text }}</p>

                <div class="mt-4 space-y-2">
                    @if ($question->isAutoGraded())
                        @foreach ($question->options as $option)
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl px-4 py-3 ring-1 ring-paper-200 transition has-[:checked]:bg-signal/10 has-[:checked]:ring-signal dark:ring-ink-700">
                                <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option['id'] }}" class="accent-signal">
                                <span dir="auto">{{ $question->type === 'true_false' ? __($option['text']) : $option['text'] }}</span>
                            </label>
                        @endforeach
                    @elseif ($question->type === 'short_answer')
                        <textarea name="answers[{{ $question->id }}]" rows="3" maxlength="{{ $question->char_limit ?? 500 }}" dir="auto" class="{{ $input }}" aria-label="{{ __('Your answer') }}"></textarea>
                        <p class="text-xs text-dust">{{ __('Up to :count characters.', ['count' => $question->char_limit ?? 500]) }}</p>
                    @else
                        <textarea name="answers[{{ $question->id }}]" rows="8" maxlength="20000" dir="auto" class="{{ $input }}" aria-label="{{ __('Your answer') }}"></textarea>
                    @endif
                </div>
            </fieldset>
        @endforeach

        <button type="submit" class="scm-btn-primary w-full !py-3" onclick="return window.quizAutoSubmit || confirm(@js(__('Submit your answers? You cannot change them afterwards.')))">{{ __('Submit quiz') }}</button>
    </form>
@endsection

@if ($deadline)
    @push('scripts')
        <script>
            // The countdown is a convenience only: the server enforces the time limit.
            (function () {
                const timer = document.getElementById('quiz-timer');
                const end = Number(timer.dataset.deadline) * 1000;
                const tick = () => {
                    const left = Math.max(0, Math.floor((end - Date.now()) / 1000));
                    timer.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
                    if (left <= 0) {
                        window.quizAutoSubmit = true;
                        document.getElementById('quiz-form').requestSubmit();
                    } else {
                        setTimeout(tick, 500);
                    }
                };
                tick();
            })();
        </script>
    @endpush
@endif
