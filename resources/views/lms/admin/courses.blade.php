@extends('layouts.lms')

@section('title', __('Manage courses'))

@section('content')
    <x-lms.header :title="__('Manage courses')" :eyebrow="__('School LMS')" :back="route('lms.home')" :back-label="__('School LMS')">
        <x-slot:description>{{ __('Create courses one by one, or import courses and the student list from CSV files.') }}</x-slot:description>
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

        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ([
                'courses' => [__('Import courses (CSV)'), __('Takes the study plan courses file as it is: course_code, title, course_type (university, faculty or program), credit_hours, prerequisites, programs (codes separated by ;). Import the programs first. A subject code that already exists is updated; new courses start as drafts.')],
                'students' => [__('Import student list (CSV)'), __('Columns: email and name (or full_name); student_number, program and subject_codes are optional. New students get an account and an email to set their password.')],
            ] as $type => [$title, $help])
                <x-academy.panel :title="$title" :description="$help">
                    <form method="POST" action="{{ route('lms.admin.import.'.$type) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <input type="file" name="file" accept=".csv,text/csv" required class="block w-full text-sm">
                        @if ($type === 'students')
                            <x-academy.field name="program_id" type="select" id="import-program" :label="__('Program for students without one in the file')" :live="false"
                                :options="['' => '—'] + $programs->mapWithKeys(fn ($program) => [$program->id => $program->label()])->all()" />
                        @endif
                        @error('file') <p class="text-sm text-signal-600">{{ $message }}</p> @enderror
                        <div class="flex flex-wrap items-center gap-3">
                            <button type="submit" class="scm-btn-primary">{{ __('Import') }}</button>
                            <a href="{{ route('lms.admin.template', $type) }}" class="text-sm underline decoration-signal underline-offset-4">{{ __('Download a template') }}</a>
                        </div>
                    </form>
                </x-academy.panel>
            @endforeach
        </div>

        <div class="grid gap-8 lg:grid-cols-[380px_minmax(0,1fr)]">
            <div class="space-y-6">
                <x-academy.panel :title="__('New course')">
                    <form method="POST" action="{{ route('lms.admin.store') }}" class="space-y-4">
                        @csrf
                        @include('lms.admin.course-fields', ['course' => null])
                        <button type="submit" class="scm-btn-primary w-full">{{ __('Create') }}</button>
                    </form>
                </x-academy.panel>

                <a href="{{ route('lms.admin.programs') }}" class="scm-btn-ghost w-full justify-center">{{ __('Programs and their import') }}</a>
            </div>

            <section>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-display text-lg font-semibold">{{ __('All courses') }} <span class="scm-label text-dust" dir="ltr">{{ $courses->count() }}</span></h2>
                    <form method="GET" action="{{ route('lms.admin.index') }}" class="flex flex-wrap items-center gap-2 text-sm" aria-label="{{ __('Show') }}">
                        <select name="type" onchange="this.form.submit()" class="rounded-full border-0 bg-paper-50 py-1.5 ps-3 pe-8 text-sm ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700" aria-label="{{ __('Requirement type') }}">
                            <option value="">{{ __('All requirement types') }}</option>
                            @foreach (\App\Models\Lms\Course::requirementOptions() as $key => $label)
                                <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <select name="program" onchange="this.form.submit()" class="max-w-64 rounded-full border-0 bg-paper-50 py-1.5 ps-3 pe-8 text-sm ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700" aria-label="{{ __('Program') }}">
                            <option value="">{{ __('All programs') }}</option>
                            @foreach ($programs as $program)
                                <option value="{{ $program->id }}" @selected($programId === $program->id)>{{ $program->label() }}</option>
                            @endforeach
                        </select>
                        <noscript><button type="submit" class="underline">{{ __('Show') }}</button></noscript>
                    </form>
                </div>
                <ul class="mt-5 divide-y divide-paper-200 overflow-hidden rounded-3xl bg-paper-50 ring-1 ring-paper-200 dark:divide-ink-700 dark:bg-ink-800 dark:ring-ink-700">
                    @forelse ($courses as $course)
                        <li>
                            <a href="{{ route('lms.admin.course', $course) }}" class="flex flex-wrap items-center gap-4 px-6 py-4 transition hover:bg-paper-100 dark:hover:bg-ink-700">
                                <span class="scm-label w-24 text-signal" dir="ltr">{{ $course->code }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-medium">{{ $course->translated('title') }}@if ($course->intake) <span class="ms-2 rounded-full bg-signal/10 px-2 py-0.5 text-xs font-normal text-signal" dir="auto">{{ $course->intake }}</span>@endif</span>
                                    <span class="text-sm text-dust">{{ $course->placementLabel() }}@if (! is_null($course->credit_hours)) · <span dir="ltr">{{ trans_choice('{0} 0 credit hours|{1} 1 credit hour|[2,*] :count credit hours', $course->credit_hours, ['count' => $course->credit_hours]) }}</span>@endif</span>
                                </span>
                                <span class="text-sm text-dust">{{ __(':s students · :i instructors', ['s' => $course->students_count, 'i' => $course->instructors_count]) }}</span>
                                @unless ($course->isPublished()) <span class="rounded-full bg-paper-200 px-3 py-1 text-xs dark:bg-ink-700">{{ __('Draft') }}</span> @endunless
                            </a>
                        </li>
                    @empty
                        <li class="px-6 py-10 text-center text-dust">{{ __('No courses yet.') }}</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endsection
