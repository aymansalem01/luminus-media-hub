@extends('layouts.lms')

@section('title', __('Imports'))

@section('content')
    <x-lms.header :title="__('Imports')" :eyebrow="__('School LMS')">
        <x-slot:description>{{ __('Bring in the study plan files in this order: programs first, then courses, then students. Importing a file again updates what is already there.') }}</x-slot:description>
    </x-lms.header>

    <div class="mx-auto max-w-7xl space-y-8 px-4 py-10 sm:px-6 lg:px-8">
        @include('admin.partials.flash')

        @if ($report = session('import'))
            <div role="status" class="rounded-2xl bg-paper-50 p-5 ring-1 ring-signal/50 dark:bg-ink-800">
                <p class="font-display font-semibold">{{ $report['title'] }}</p>
                <p class="mt-1 text-sm">{{ __(':created created, :updated already existed or updated.', ['created' => $report['created'], 'updated' => $report['updated']]) }}</p>
                @if ($report['problems'])
                    <p class="mt-3 text-sm font-medium text-signal-600">{{ __('Lines that need attention:') }}</p>
                    <ul class="mt-1 list-disc space-y-1 ps-5 text-sm">
                        @foreach (array_slice($report['problems'], 0, 50) as $problem) <li>{{ $problem }}</li> @endforeach
                    </ul>
                @endif
            </div>
        @endif
        @error('file') <p role="alert" class="rounded-2xl bg-signal/10 p-4 text-sm text-signal-600">{{ $message }}</p> @enderror

        <div class="grid gap-6 lg:grid-cols-3">
            @foreach ([
                'programs' => ['1', __('Programs'), __('The study plan programs file as it is: code, name, description. Credit hours are read from the description. Afterwards, set each program\'s qualification level on the Programs page.')],
                'courses' => ['2', __('Courses'), __('The study plan courses file as it is: course_code, title, course_type (university, college or program), credit_hours, prerequisites, programs (codes separated by ;). New courses start as drafts.')],
                'students' => ['3', __('Students'), __('Columns: email and name (or full_name); student_number, program, intake and subject_codes are optional. New students get an account and an email to set their password.')],
            ] as $type => [$step, $title, $help])
                <section class="flex flex-col rounded-3xl bg-paper-50 p-6 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <div class="flex items-center gap-3">
                        <span class="flex size-9 items-center justify-center rounded-full bg-signal font-display font-bold text-white">{{ $step }}</span>
                        <h2 class="font-display text-lg font-semibold">{{ $title }}</h2>
                    </div>
                    <p class="mt-3 text-sm text-dust">{{ $help }}</p>
                    <form method="POST" action="{{ route('lms.admin.import.'.$type) }}" enctype="multipart/form-data" class="mt-auto space-y-4 pt-5">
                        @csrf
                        <input type="file" name="file" accept=".csv,text/csv" required class="block w-full text-sm" aria-label="{{ __('CSV file') }}">
                        @if ($type === 'students')
                            <x-academy.field name="intake_id" type="select" id="import-intake" :label="__('Intake for students without one in the file')" :live="false"
                                :options="['' => '—'] + $intakes->mapWithKeys(fn ($intake) => [$intake->id => $intake->label()])->all()" />
                            <x-academy.field name="program_id" type="select" id="import-program" :label="__('Program for students without one in the file')" :live="false" :hint="__('Not needed when an intake is chosen: the intake belongs to a program.')"
                                :options="['' => '—'] + $programs->mapWithKeys(fn ($program) => [$program->id => $program->label()])->all()" />
                        @endif
                        <div class="flex flex-wrap items-center gap-3">
                            <button type="submit" class="scm-btn-primary">{{ __('Import') }}</button>
                            <a href="{{ route('lms.admin.template', $type) }}" class="text-sm underline decoration-signal underline-offset-4">{{ __('Download a template') }}</a>
                        </div>
                    </form>
                </section>
            @endforeach
        </div>
    </div>
@endsection
