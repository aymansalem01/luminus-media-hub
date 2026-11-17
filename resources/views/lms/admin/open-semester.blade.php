@extends('layouts.lms')

@section('title', __('Open a semester'))

@section('content')
    <x-lms.header :title="__('Open a semester')" :eyebrow="__('Semesters and intakes')" :back="route('lms.admin.terms')" :back-label="__('Semesters and intakes')">
        <x-slot:description>{{ __('Pick an intake and a semester, tick the subjects taught this semester, and the LMS makes each course: named with the intake code, copied from the last run of the subject, with the intake\'s students enrolled.') }}</x-slot:description>
    </x-lms.header>

    <div class="mx-auto max-w-5xl space-y-8 px-4 py-10 sm:px-6 lg:px-8">
        @include('admin.partials.flash')

        <form method="GET" action="{{ route('lms.admin.open') }}" class="grid gap-4 rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 sm:grid-cols-[1fr_1fr_auto] sm:items-end dark:bg-ink-800 dark:ring-ink-700">
            <x-academy.field name="intake" type="select" :label="__('Intake')" :value="$intake?->id" required :live="false"
                :options="['' => __('Choose an intake')] + $intakes->mapWithKeys(fn ($i) => [$i->id => $i->label()])->all()" />
            <x-academy.field name="semester" type="select" :label="__('Semester')" :value="$semester?->id" required :live="false"
                :options="['' => __('Choose a semester')] + $semesters->mapWithKeys(fn ($s) => [$s->id => $s->label()])->all()" />
            <button type="submit" class="scm-btn-ghost">{{ __('Show subjects') }}</button>
        </form>

        @if ($intakes->isEmpty() || $semesters->isEmpty())
            <p class="text-sm text-dust">{{ __('Add at least one semester and one intake first.') }} <a href="{{ route('lms.admin.terms') }}" class="underline decoration-signal underline-offset-4">{{ __('Semesters and intakes') }}</a></p>
        @endif

        @if ($intake && $semester)
            @error('subject_ids') <p role="alert" class="rounded-2xl bg-signal/10 p-4 text-sm text-signal-600">{{ $message }}</p> @enderror

            @if ($subjects->isEmpty())
                <p class="rounded-2xl bg-paper-50 px-8 py-10 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('No study plan subjects for this program yet. Import the courses first.') }}</p>
            @else
                <form method="POST" action="{{ route('lms.admin.open.store') }}" class="space-y-6">
                    @csrf
                    <input type="hidden" name="intake_id" value="{{ $intake->id }}">
                    <input type="hidden" name="semester_id" value="{{ $semester->id }}">

                    @foreach ($subjects->groupBy('requirement') as $requirement => $group)
                        <fieldset class="rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                            <legend class="sr-only">{{ $group->first()->requirementLabel() }}</legend>
                            <div class="flex items-center justify-between gap-3 border-b border-paper-200 px-5 py-3 dark:border-ink-700">
                                <h2 class="font-display font-semibold">{{ $group->first()->requirementLabel() }}</h2>
                                <button type="button" class="text-sm underline decoration-signal underline-offset-4"
                                    onclick="this.closest('fieldset').querySelectorAll('input[type=checkbox]:not(:disabled)').forEach(box => box.checked = true)">{{ __('Tick all') }}</button>
                            </div>
                            <ul class="divide-y divide-paper-200 dark:divide-ink-700">
                                @foreach ($group as $subject)
                                    @php($done = $opened->get($subject->id))
                                    <li>
                                        <label @class(['flex items-center gap-4 px-5 py-3 text-sm', 'opacity-60' => $done])>
                                            <input type="checkbox" name="subject_ids[]" value="{{ $subject->id }}" class="size-4 rounded accent-signal" @disabled($done) @checked(in_array($subject->id, old('subject_ids', [])))>
                                            <span class="scm-label w-28 shrink-0 text-signal" dir="ltr">{{ $subject->code }}</span>
                                            <span class="min-w-0 flex-1" dir="{{ $subject->translatedDirection('title') }}">{{ $subject->translated('title') }}</span>
                                            @if ($done)
                                                <span class="text-xs text-dust">{{ __('Already opened') }} <span dir="ltr">{{ $done->semester?->code }}</span></span>
                                            @elseif (! is_null($subject->credit_hours))
                                                <span class="text-xs text-dust" dir="ltr">{{ trans_choice('{0} 0 credit hours|{1} 1 credit hour|[2,*] :count credit hours', $subject->credit_hours, ['count' => $subject->credit_hours]) }}</span>
                                            @endif
                                        </label>
                                    </li>
                                @endforeach
                            </ul>
                        </fieldset>
                    @endforeach

                    <label class="flex items-start gap-3 rounded-2xl bg-paper-50 p-4 text-sm ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                        <input type="checkbox" name="publish" value="1" class="mt-0.5 size-4 rounded accent-signal" @checked(old('publish'))>
                        <span><span class="font-medium">{{ __('Publish them now') }}</span>
                            <span class="block text-dust">{{ __('Students see the courses straight away. Leave it unticked to keep them as drafts while the lecturers prepare them.') }}</span></span>
                    </label>

                    <button type="submit" class="scm-btn-primary" onclick="return confirm(@js(__('Create the ticked courses for :intake in :semester?', ['intake' => $intake->code, 'semester' => $semester->code])))">
                        {{ __('Open these courses for :intake', ['intake' => $intake->code]) }}
                    </button>
                </form>
            @endif
        @endif
    </div>
@endsection
