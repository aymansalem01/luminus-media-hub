@extends('layouts.lms')

@section('title', __('Course Admin'))

@section('content')
    @include('lms.partials.course-header')

    <div class="mx-auto max-w-7xl space-y-10 px-4 py-8 sm:px-6 lg:px-8">
        @include('admin.partials.flash')

        @if (session('skipped'))
            <div class="rounded-2xl bg-signal/10 px-5 py-4 text-sm">
                <p class="font-medium text-signal-600">{{ __('These items could not be brought in:') }}</p>
                <ul class="mt-1 list-disc ps-5">@foreach (session('skipped') as $name) <li dir="auto">{{ $name }}</li> @endforeach</ul>
            </div>
        @endif

        {{-- New intake: copy the whole course under a new name --}}
        <section>
            <h2 class="scm-label text-dust">{{ __('New intake') }}</h2>
            <p class="mt-2 max-w-3xl text-sm text-dust">{{ __('Copy this course for a new intake instead of building it again. The copy gets the teaching material and the same instructors. Students, submissions, grades, live classes and due dates are not copied.') }}</p>

            <form method="POST" action="{{ route('lms.course.duplicate', $course) }}" class="mt-5 rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                @csrf
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <x-academy.field name="intake_id" type="select" :label="__('Intake')" required
                        :options="['' => __('Choose an intake')] + \App\Models\Lms\Intake::with('program')->orderByDesc('starts_on')->get()->mapWithKeys(fn ($intake) => [$intake->id => $intake->label()])->all()" />
                    <x-academy.field name="semester_id" type="select" :label="__('Semester')"
                        :options="['' => '—'] + \App\Models\Lms\Semester::orderByDesc('starts_on')->get()->mapWithKeys(fn ($semester) => [$semester->id => $semester->label()])->all()" />
                    <x-academy.field name="code" :label="__('New subject code')" dir="ltr" maxlength="32" :placeholder="'F1026-'.($course->subject?->code ?? $course->code)" :hint="__('Leave empty to use the intake code + subject code.')" />
                    <x-academy.field name="title_ar" :label="__('Title in Arabic')" :value="$course->title_ar" dir="rtl" maxlength="255" />
                    <x-academy.field name="title_en" :label="__('Title in English')" :value="$course->title_en" dir="ltr" maxlength="255" />
                </div>

                <fieldset class="mt-5">
                    <legend class="text-sm font-medium">{{ __('What to copy') }}</legend>
                    <div class="mt-2 flex flex-wrap gap-x-6 gap-y-2 text-sm">
                        @foreach ([
                            'lessons' => __('Lessons and their content'),
                            'rubrics' => __('Rubrics'),
                            'assignments' => __('Assignments'),
                            'quizzes' => __('Quizzes'),
                            'grades' => __('Grade items and weights'),
                        ] as $part => $label)
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="parts[]" value="{{ $part }}" class="size-4 rounded accent-signal" @checked(in_array($part, old('parts', \App\Support\CourseDuplicator::PARTS), true))>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <button type="submit" class="scm-btn-primary mt-5" onclick="return confirm(@js(__('Create a new course for this intake from this one?')))">{{ __('Copy course for new intake') }}</button>
            </form>
        </section>

        {{-- Course structure: export, import, copy --}}
        <section>
            <h2 class="scm-label text-dust">{{ __('Course Structure') }}</h2>
            <p class="mt-2 max-w-3xl text-sm text-dust">{{ __('Move lessons between courses the same way as in Brightspace: download them as one zip, then import that zip into another course.') }}</p>

            <div class="mt-5 grid gap-4 lg:grid-cols-3">
                <div class="rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <h3 class="font-medium">{{ __('Export') }}</h3>
                    <p class="mt-1 text-xs text-dust">{{ __('Every lesson with its pages, drawings and files, as one zip.') }}</p>
                    <a href="{{ route('lms.content.export', $course) }}" class="scm-btn-primary mt-4 w-full">{{ __('Download zip') }}</a>
                </div>

                <form method="POST" action="{{ route('lms.content.import', $course) }}" enctype="multipart/form-data" class="rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    @csrf
                    <h3 class="font-medium">{{ __('Import') }}</h3>
                    <p class="mt-1 text-xs text-dust">{{ __('A zip exported from here or from Brightspace. Its lessons are added after the ones already here.') }}</p>
                    <input type="file" name="package" accept=".zip,application/zip" required class="mt-3 block w-full text-xs">
                    @error('package') <p class="mt-2 text-sm text-signal-600">{{ $message }}</p> @enderror
                    <button type="submit" class="scm-btn-ghost mt-3 w-full">{{ __('Import zip') }}</button>
                </form>

                <form method="POST" action="{{ route('lms.content.copy', $course) }}" class="rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    @csrf
                    <h3 class="font-medium">{{ __('Copy from another course') }}</h3>
                    <p class="mt-1 text-xs text-dust">{{ __('Copies every lesson straight from a course you teach.') }}</p>
                    @if ($copySources->isEmpty())
                        <p class="mt-3 text-sm text-dust">{{ __('You have no other course with content.') }}</p>
                    @else
                        <select name="from" required aria-label="{{ __('Copy from another course') }}" class="mt-3 block w-full rounded-xl border-0 bg-white px-3 py-2 text-sm text-ink ring-1 ring-paper-300 dark:bg-ink-900 dark:text-paper dark:ring-ink-600">
                            @foreach ($copySources as $source) <option value="{{ $source->id }}">{{ $source->code }} · {{ $source->translated('title') }}</option> @endforeach
                        </select>
                        <button type="submit" class="scm-btn-ghost mt-3 w-full" onclick="return confirm(@js(__('Copy all lessons from that course into this one?')))">{{ __('Copy lessons') }}</button>
                    @endif
                </form>
            </div>
        </section>

        @can('administer', \App\Models\Lms\Course::class)
            {{-- Administrators only --}}
            <section>
                <h2 class="scm-label text-dust">{{ __('Course settings') }}</h2>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <p class="text-sm text-dust">{{ __('Course name and code, its program, its instructors and its enrolled students.') }}</p>
                    <a href="{{ route('lms.admin.course', $course) }}" class="scm-btn-ghost">{{ __('Open course settings') }}</a>
                </div>
            </section>
        @endcan
    </div>
@endsection
