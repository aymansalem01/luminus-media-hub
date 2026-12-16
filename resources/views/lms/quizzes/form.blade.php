@extends('layouts.lms')

@section('title', $quiz ? $quiz->title : __('New quiz'))

@php
    $fmt = fn ($number) => rtrim(rtrim(number_format((float) $number, 2, '.', ''), '0'), '.');
    $typeNames = ['multiple_choice' => __('Multiple choice'), 'true_false' => __('True / False'), 'short_answer' => __('Short answer'), 'long_answer' => __('Long answer')];
    $locked = $quiz && $quiz->attempts()->exists();
    $input = 'block w-full rounded-xl border-0 bg-white px-4 py-2.5 text-sm text-ink ring-1 ring-paper-300 focus:outline-none focus:ring-2 focus:ring-signal dark:bg-ink-900 dark:text-paper dark:ring-ink-600';
@endphp

@section('content')
    <x-lms.header :title="$quiz ? $quiz->title : __('New quiz')" :eyebrow="$course->code.' - '.__('Quizzes')" :back="route('lms.quizzes', $course)" :back-label="__('Quizzes')">
        @if ($quiz)
            <x-slot:actions><a href="{{ route('lms.quizzes.results', [$course, $quiz]) }}" class="scm-btn-ghost">{{ __('Results') }}</a></x-slot:actions>
        @endif
    </x-lms.header>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[380px_minmax(0,1fr)] lg:px-8">
        {{-- Settings --}}
        <div>
            @include('admin.partials.flash')
            <x-academy.panel :title="__('Quiz settings')">
                <form method="POST" class="space-y-4" action="{{ $quiz ? route('lms.quizzes.update', [$course, $quiz]) : route('lms.quizzes.store', $course) }}">
                    @csrf
                    @if ($quiz) @method('PUT') @endif
                    <x-academy.field name="title" :label="__('Title')" :value="$quiz?->title" required maxlength="255" />
                    <x-academy.field name="description" type="textarea" rows="3" :label="__('Instructions')" :value="$quiz?->description" />
                    <x-academy.field name="available_at" type="datetime-local" :label="__('Available from')" :value="$quiz?->available_at?->format('Y-m-d\TH:i')" dir="ltr" :hint="__('Leave empty to make it available immediately.')" />
                    <x-academy.field name="time_limit_minutes" type="number" :label="__('Time limit (minutes)')" :value="$quiz?->time_limit_minutes" dir="ltr" min="1" max="600" :hint="__('Leave empty for no time limit.')" />
                    <x-academy.field name="max_attempts" type="number" :label="__('Attempts allowed')" :value="$quiz ? $quiz->max_attempts : 1" dir="ltr" min="1" max="20" :hint="__('Leave empty for unlimited attempts. The best attempt counts.')" />
                    <x-academy.field name="due_at" type="datetime-local" :label="__('Due date')" :value="$quiz?->due_at?->format('Y-m-d\TH:i')" dir="ltr" />
                    @if ($quiz)
                        <x-academy.field name="status" type="select" :label="__('Status')" :value="$quiz->status"
                            :options="['draft' => __('Draft - hidden from students'), 'published' => __('Published - students can take it')]" />
                    @endif
                    <button type="submit" class="scm-btn-primary w-full">{{ $quiz ? __('Save') : __('Create quiz') }}</button>
                </form>
            </x-academy.panel>

            @if ($quiz)
                <form method="POST" action="{{ route('lms.quizzes.destroy', [$course, $quiz]) }}" class="mt-4" onsubmit="return confirm(@js(__('Delete this quiz, its attempts and its grades?')))">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-sm text-dust underline hover:text-signal">{{ __('Delete quiz') }}</button>
                </form>
            @endif
        </div>

        {{-- Questions --}}
        @if ($quiz)
            <section class="space-y-5">
                <h2 class="font-display text-lg font-semibold">{{ __('Questions') }} - <span dir="ltr">{{ $fmt($quiz->totalPoints()) }} {{ __('pts') }}</span></h2>

                @if ($locked)
                    <p class="rounded-2xl bg-signal/10 px-5 py-4 text-sm text-signal-600">{{ __('Students have already taken this quiz, so its questions are locked.') }}</p>
                @endif

                @foreach ($quiz->questions as $number => $question)
                    <div class="rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                        <div class="flex items-start justify-between gap-4">
                            <p class="scm-label text-dust"><span dir="ltr">{{ $number + 1 }}</span> - {{ $typeNames[$question->type] }} - <span dir="ltr">{{ $fmt($question->points) }} {{ __('pts') }}</span></p>
                            @unless ($locked)
                                <form method="POST" action="{{ route('lms.quizzes.questions.destroy', [$course, $quiz, $question]) }}" onsubmit="return confirm(@js(__('Delete this question?')))">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs text-dust underline hover:text-signal">{{ __('Delete') }}</button>
                                </form>
                            @endunless
                        </div>
                        <p class="mt-2 whitespace-pre-line font-medium" dir="auto">{{ $question->text }}</p>
                        @if ($question->options)
                            <ul class="mt-3 space-y-1 text-sm">
                                @foreach ($question->options as $option)
                                    <li @class(['flex items-center gap-2', 'font-semibold text-signal' => $option['id'] === $question->correct_answer])>
                                        <span class="size-2 rounded-full {{ $option['id'] === $question->correct_answer ? 'bg-signal' : 'bg-paper-300 dark:bg-ink-600' }}"></span>
                                        <span dir="auto">{{ $question->type === 'true_false' ? __($option['text']) : $option['text'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach

                @unless ($locked)
                    @error('options') <p role="alert" class="rounded-2xl bg-signal/10 px-5 py-3 text-sm text-signal-600">{{ $message }}</p> @enderror
                    @error('text') <p role="alert" class="rounded-2xl bg-signal/10 px-5 py-3 text-sm text-signal-600">{{ $message }}</p> @enderror

                    {{-- One small form per question type --}}
                    @foreach ($typeNames as $type => $name)
                        <details class="rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700" @if (old('type') === $type) open @endif>
                            <summary class="cursor-pointer list-none px-5 py-4 font-medium">+ {{ __('Add question') }}: {{ $name }}</summary>
                            <form method="POST" action="{{ route('lms.quizzes.questions.store', [$course, $quiz]) }}" class="space-y-4 border-t border-paper-200 p-5 dark:border-ink-700">
                                @csrf
                                <input type="hidden" name="type" value="{{ $type }}">
                                <label class="block text-sm font-medium">{{ __('Question') }}
                                    <textarea name="text" rows="3" required maxlength="5000" dir="auto" class="{{ $input }} mt-2">{{ old('type') === $type ? old('text') : '' }}</textarea>
                                </label>

                                @if ($type === 'multiple_choice')
                                    <fieldset class="space-y-2">
                                        <legend class="text-sm font-medium">{{ __('Choices - select the correct one') }}</legend>
                                        @for ($index = 0; $index < $maxOptions; $index++)
                                            <div class="flex items-center gap-3">
                                                <input type="radio" name="correct" value="{{ $index }}" class="accent-signal" aria-label="{{ __('Correct answer') }} {{ $index + 1 }}" @checked((string) old('correct', '0') === (string) $index)>
                                                <input type="text" name="options[{{ $index }}]" maxlength="500" dir="auto" class="{{ $input }}" placeholder="{{ __('Choice') }} {{ $index + 1 }}" value="{{ old('type') === $type ? old("options.$index") : '' }}">
                                            </div>
                                        @endfor
                                    </fieldset>
                                @elseif ($type === 'true_false')
                                    <fieldset class="flex gap-6 text-sm">
                                        <legend class="mb-2 font-medium">{{ __('Correct answer') }}</legend>
                                        <label class="flex items-center gap-2"><input type="radio" name="correct" value="true" class="accent-signal" checked> {{ __('True') }}</label>
                                        <label class="flex items-center gap-2"><input type="radio" name="correct" value="false" class="accent-signal"> {{ __('False') }}</label>
                                    </fieldset>
                                @elseif ($type === 'short_answer')
                                    <label class="block text-sm font-medium">{{ __('Character limit') }}
                                        <input type="number" name="char_limit" value="500" min="20" max="5000" dir="ltr" class="{{ $input }} mt-2 max-w-40">
                                    </label>
                                    <p class="text-xs text-dust">{{ __('Written answers are marked by the instructor.') }}</p>
                                @else
                                    <p class="text-xs text-dust">{{ __('Written answers are marked by the instructor.') }}</p>
                                @endif

                                <div class="flex flex-wrap items-end gap-4">
                                    <label class="block text-sm font-medium">{{ __('Points') }}
                                        <input type="number" name="points" value="1" min="0.25" max="100" step="0.25" dir="ltr" required class="{{ $input }} mt-2 w-28">
                                    </label>
                                    <button type="submit" class="scm-btn-primary">{{ __('Add question') }}</button>
                                </div>
                            </form>
                        </details>
                    @endforeach
                @endunless
            </section>
        @else
            <p class="self-start rounded-2xl bg-paper-50 px-8 py-12 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('Save the quiz settings first, then add its questions here.') }}</p>
        @endif
    </div>
@endsection