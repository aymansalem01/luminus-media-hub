@extends('layouts.lms')

@section('title', $quiz->title)

@php
    $fmt = fn ($number) => rtrim(rtrim(number_format((float) $number, 2, '.', ''), '0'), '.');
    $answers = $attempt->answers ?? [];
    $manual = $attempt->manual_scores ?? [];
    $input = 'block rounded-xl border-0 bg-white px-3 py-2 text-sm text-ink ring-1 ring-paper-300 focus:outline-none focus:ring-2 focus:ring-signal dark:bg-ink-900 dark:text-paper dark:ring-ink-600';
@endphp

@section('content')
    <x-lms.header :title="$canTeach ? trim($attempt->student->student_number.' '.$attempt->student->name) : $quiz->title" :eyebrow="$canTeach ? $quiz->title : $course->code.' - '.__('Quizzes')"
        :back="$canTeach ? route('lms.quizzes.results', [$course, $quiz]) : route('lms.quiz', [$course, $quiz])" :back-label="$canTeach ? __('Results') : $quiz->title">
        <x-slot:description><span class="scm-label" dir="ltr">{{ __('Submitted :when', ['when' => $attempt->submitted_at?->format('D j M Y · H:i') ?? '-']) }}</span></x-slot:description>
    </x-lms.header>

    <div class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @include('admin.partials.flash')

        <section class="rounded-2xl bg-ink p-6 text-paper">
            <p class="scm-label text-dust-light">{{ __('Score') }}</p>
            @if ($showScore)
                <p class="mt-2 font-display text-5xl font-bold" dir="ltr">{{ $fmt($attempt->score) }} <span class="text-2xl text-paper/60">/ {{ $fmt($attempt->max_score) }}</span></p>
                @if ($attempt->pendingManualCount() > 0)
                    <p class="mt-2 text-sm text-dust-light">{{ __('Some written answers are still waiting to be marked.') }}</p>
                @endif
                @if (! $canTeach && ! $released)
                    <p class="mt-2 text-sm text-dust-light">{{ __('This score is provisional until your instructor releases the grade.') }}</p>
                @endif
            @else
                <p class="mt-2 text-lg">{{ __('Your instructor has not released the grade yet.') }}</p>
            @endif
        </section>

        <form method="POST" action="{{ route('lms.quizzes.mark', [$course, $quiz, $attempt]) }}" class="space-y-5">
            @csrf
            @foreach ($quiz->questions as $number => $question)
                @php($answer = $answers[(string) $question->id] ?? null)
                <div class="rounded-2xl bg-paper-50 p-6 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <p class="scm-label text-dust"><span dir="ltr">{{ $number + 1 }}</span> - <span dir="ltr">{{ $fmt($question->points) }} {{ __('pts') }}</span></p>
                    <p class="mt-2 whitespace-pre-line font-medium" dir="auto">{{ $question->text }}</p>

                    @if ($question->isAutoGraded())
                        <ul class="mt-3 space-y-1 text-sm">
                            @foreach ($question->options as $option)
                                @php($picked = $option['id'] === $answer)
                                {{-- The answer key is shown to instructors only. --}}
                                @php($correct = $canTeach && $option['id'] === $question->correct_answer)
                                <li @class(['flex items-center gap-2 rounded-lg px-3 py-2', 'bg-signal/10 font-semibold' => $picked, 'ring-1 ring-signal' => $correct])>
                                    <span class="size-2 rounded-full {{ $picked ? 'bg-signal' : 'bg-paper-300 dark:bg-ink-600' }}"></span>
                                    <span dir="auto">{{ $question->type === 'true_false' ? __($option['text']) : $option['text'] }}</span>
                                    @if ($picked) <span class="ms-auto text-xs text-dust">{{ $canTeach ? __('Student answer') : __('Your answer') }}</span> @endif
                                    @if ($correct) <span class="text-xs text-signal">{{ __('Correct answer') }}</span> @endif
                                </li>
                            @endforeach
                        </ul>
                        @if ($answer === null) <p class="mt-2 text-sm text-dust">{{ __('Not answered') }}</p> @endif
                    @else
                        <div class="mt-3 whitespace-pre-line rounded-xl bg-white p-4 leading-relaxed ring-1 ring-paper-200 dark:bg-ink-900 dark:ring-ink-700" dir="auto">{{ $answer ?? __('Not answered') }}</div>
                        @if ($canTeach)
                            <label class="mt-3 flex items-center gap-3 text-sm font-medium">{{ __('Points awarded') }}
                                <input type="number" name="points[{{ $question->id }}]" value="{{ array_key_exists((string) $question->id, $manual) ? $fmt($manual[(string) $question->id]) : '' }}" min="0" max="{{ $question->points }}" step="0.25" dir="ltr" class="{{ $input }} w-24">
                                <span class="text-dust" dir="ltr">/ {{ $fmt($question->points) }}</span>
                            </label>
                        @elseif ($showScore && array_key_exists((string) $question->id, $manual))
                            <p class="mt-2 text-sm font-semibold" dir="ltr">{{ $fmt($manual[(string) $question->id]) }} / {{ $fmt($question->points) }}</p>
                        @endif
                    @endif
                </div>
            @endforeach

            @if ($canTeach && $quiz->questions->contains(fn ($question) => ! $question->isAutoGraded()))
                <button type="submit" class="scm-btn-primary w-full !py-3">{{ __('Save marks') }}</button>
            @endif
        </form>
    </div>
@endsection