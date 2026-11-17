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
                'courses' => [__('Import courses (CSV)'), __('Columns: subject_code, title_en, title_ar, program, instructor_emails, status. Write the program with its level, such as "Film (BA)", or "University" for a university requirement. A subject code that already exists is updated.')],
                'students' => [__('Import student list (CSV)'), __('Columns: student_number, name, email, program, subject_codes. New students get an account and an email to set their password. Separate several subject codes with a space.')],
            ] as $type => [$title, $help])
                <x-academy.panel :title="$title" :description="$help">
                    <form method="POST" action="{{ route('lms.admin.import.'.$type) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <input type="file" name="file" accept=".csv,text/csv" required class="block w-full text-sm">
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

                <x-academy.panel :title="__('New program')">
                    <form method="POST" action="{{ route('lms.admin.programs.store') }}" class="space-y-4">
                        @csrf
                        <x-academy.field name="name_ar" :label="__('Name in Arabic')" dir="rtl" required maxlength="255" :live="false" />
                        <x-academy.field name="name_en" :label="__('Name in English')" dir="ltr" required maxlength="255" :live="false" />
                        <button type="submit" class="scm-btn-ghost w-full">{{ __('Add program') }}</button>
                    </form>
                </x-academy.panel>
            </div>

            <section>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-display text-lg font-semibold">{{ __('All courses') }} <span class="scm-label text-dust" dir="ltr">{{ $courses->count() }}</span></h2>
                    <nav class="flex flex-wrap gap-2 text-sm" aria-label="{{ __('Show') }}">
                        @foreach (['' => __('All'), 'program' => __('Program courses'), 'university' => __('University requirements')] as $key => $label)
                            <a href="{{ route('lms.admin.index', $key ? ['type' => $key] : []) }}" @class(['rounded-full px-3 py-1 ring-1', 'bg-signal text-ink ring-signal' => ($type ?? '') === $key, 'ring-paper-200 hover:ring-signal dark:ring-ink-700' => ($type ?? '') !== $key])>{{ $label }}</a>
                        @endforeach
                    </nav>
                </div>
                <ul class="mt-5 divide-y divide-paper-200 overflow-hidden rounded-3xl bg-paper-50 ring-1 ring-paper-200 dark:divide-ink-700 dark:bg-ink-800 dark:ring-ink-700">
                    @forelse ($courses as $course)
                        <li>
                            <a href="{{ route('lms.admin.course', $course) }}" class="flex flex-wrap items-center gap-4 px-6 py-4 transition hover:bg-paper-100 dark:hover:bg-ink-700">
                                <span class="scm-label w-24 text-signal" dir="ltr">{{ $course->code }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-medium">{{ $course->translated('title') }}@if ($course->intake) <span class="ms-2 rounded-full bg-signal/10 px-2 py-0.5 text-xs font-normal text-signal" dir="auto">{{ $course->intake }}</span>@endif</span>
                                    <span class="text-sm text-dust">{{ $course->is_university_requirement ? __('University requirement') : $course->program?->label() }}</span>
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
