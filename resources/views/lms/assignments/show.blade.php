@extends('layouts.lms')

@section('title', $assignment->title)

@php($fmt = fn ($number) => rtrim(rtrim(number_format((float) $number, 2), '0'), '.'))

@section('content')
    <x-lms.header :title="$assignment->title" :eyebrow="$course->code.' - '.__('Assignments')" :back="route('lms.assignments', $course)" :back-label="__('Assignments')">
        <x-slot:description>
            <span class="scm-label" dir="ltr">{{ $assignment->due_at ? __('Due').' '.$assignment->due_at->format('D j M Y · H:i') : __('No due date') }} - {{ $fmt($assignment->max_score) }} {{ __('pts') }}</span>
        </x-slot:description>
        @if ($canTeach)
            <x-slot:actions><a href="{{ route('lms.assignments.edit', [$course, $assignment]) }}" class="scm-btn-ghost">{{ __('Edit') }}</a></x-slot:actions>
        @endif
    </x-lms.header>

    <div class="mx-auto max-w-5xl space-y-8 px-4 py-8 sm:px-6 lg:px-8">
        @include('admin.partials.flash')

        @if (filled($assignment->instructions) || $assignment->attachment_path)
            <section>
                <h2 class="scm-label text-dust">{{ __('Instructions') }}</h2>
                @if (filled($assignment->instructions))
                    <div class="mt-3 whitespace-pre-line leading-loose" dir="auto">{{ $assignment->instructions }}</div>
                @endif
                @if ($assignment->attachment_path)
                    <a href="{{ route('lms.assignments.attachment', [$course, $assignment]) }}" class="scm-btn-ghost mt-4 inline-flex">{{ __('Download assignment sheet') }}{{ $assignment->attachment_name ? ' - '.$assignment->attachment_name : '' }}</a>
                @endif
            </section>
        @endif

        @if ($assignment->rubric)
            <section>
                <h2 class="scm-label mb-3 text-dust">{{ __('Rubric') }} - {{ $assignment->rubric->title }}</h2>
                <x-lms.rubric :rubric="$assignment->rubric" :selected="$canTeach ? [] : ($entry?->rubric_selection ?? [])" />
            </section>
        @endif

        @if ($canTeach)
            {{-- Every enrolled student, with their submission and grade --}}
            <section>
                <h2 class="scm-label mb-3 text-dust">{{ __('Submissions') }} - <span dir="ltr">{{ $submissions->count() }} / {{ $students->count() }}</span></h2>
                <ul class="divide-y divide-paper-200 overflow-hidden rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:divide-ink-700 dark:bg-ink-800 dark:ring-ink-700">
                    @forelse ($students as $student)
                        @php($submission = $submissions->get($student->id))
                        @php($entry = $entries->get($student->id))
                        <li class="flex flex-wrap items-center gap-4 px-5 py-3">
                            <span class="min-w-0 flex-1">
                                <x-lms.student-name :student="$student" class="font-medium" />
                                <span class="scm-label text-dust" dir="ltr">{{ $submission ? $submission->submitted_at->format('j M · H:i') : '-' }}</span>
                            </span>
                            @if ($entry && $entry->score !== null)
                                <span class="font-semibold" dir="ltr">{{ $fmt($entry->score) }} / {{ $fmt($assignment->max_score) }}</span>
                                <span @class(['rounded-full px-3 py-1 text-xs', 'bg-signal text-white' => $entry->isReleased(), 'bg-paper-200 dark:bg-ink-700' => ! $entry->isReleased()])>{{ $entry->isReleased() ? __('Released') : __('Draft grade') }}</span>
                            @endif
                            @if ($submission)
                                <a href="{{ route('lms.assignments.grade', [$course, $assignment, $submission]) }}" class="scm-btn-primary !px-4 !py-1.5 text-xs">{{ $entry?->score !== null ? __('Review') : __('Grade') }}</a>
                            @else
                                <span class="text-xs text-dust">{{ __('Not submitted') }}</span>
                            @endif
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-dust">{{ __('No students are enrolled in this course yet.') }}</li>
                    @endforelse
                </ul>
            </section>
        @else
            {{-- The student's own grade, then their submission --}}
            @if ($entry)
                <section class="rounded-2xl bg-signal p-6 text-white">
                    <p class="scm-label text-white/80">{{ __('Your grade') }}</p>
                    <p class="mt-2 font-display text-5xl font-bold" dir="ltr">{{ $fmt($entry->score) }} <span class="text-2xl text-white/70">/ {{ $fmt($assignment->max_score) }}</span></p>
                    @if (filled($entry->feedback))
                        <p class="mt-4 whitespace-pre-line leading-relaxed text-white/90" dir="auto">{{ $entry->feedback }}</p>
                    @endif
                </section>
            @endif

            <x-academy.panel :title="$submission ? __('Your submission') : __('Submit your work')"
                :description="$submission ? __('Submitted :when', ['when' => $submission->submitted_at->format('D j M Y · H:i')]) : null">
                @if ($isPreview)
                    <p class="rounded-xl bg-paper-200/60 px-4 py-3 text-sm text-dust dark:bg-ink-700">{{ __('Students hand in their work here. In student view you can see the page, but not submit.') }}</p>
                @elseif ($entry)
                    @if (filled($submission?->text)) <div class="whitespace-pre-line leading-loose" dir="auto">{{ $submission->text }}</div> @endif
                    @if ($submission?->link_url) <a href="{{ $submission->link_url }}" target="_blank" rel="noopener noreferrer" class="mt-3 block text-signal underline" dir="ltr">{{ $submission->link_url }}</a> @endif
                    @if ($submission?->file_path) <a href="{{ route('lms.assignments.file', [$course, $assignment, $submission]) }}" class="scm-btn-ghost mt-4">{{ $submission->file_name }}</a> @endif
                @else
                    <form method="POST" action="{{ route('lms.assignments.submit', [$course, $assignment]) }}" enctype="multipart/form-data" class="space-y-5">
                        @csrf
                        <x-academy.field name="text" type="textarea" rows="8" :label="__('Your answer')" :value="$submission?->text" dir="auto" />
                        <x-academy.field name="link_url" type="url" :label="__('Link to your work')" :value="$submission?->link_url" dir="ltr" maxlength="500" placeholder="https://" />
                        <x-academy.field name="file" type="file" :label="__('File')"
                            :hint="$submission?->file_name ? __('Current file: :name. Choose a new one to replace it.', ['name' => $submission->file_name]) : __('PDF, Office, images, audio, video or ZIP. Up to 50 MB.')" />
                        <button type="submit" class="scm-btn-primary w-full !py-3">{{ $submission ? __('Submit again') : __('Submit') }}</button>
                    </form>
                @endif
            </x-academy.panel>
        @endif
    </div>
@endsection