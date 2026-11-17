@extends('layouts.lms')

@section('title', __('LMS:Courses'))

@php($select = 'rounded-full border-0 bg-paper-50 py-1.5 ps-3 pe-8 text-sm ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700')

@section('content')
    <x-lms.header :title="__('LMS:Courses')" :eyebrow="__('School LMS')">
        <x-slot:description>{{ __('Study plan subjects and each intake\'s courses. Open a course to teach it; use Settings for its code, programs and people.') }}</x-slot:description>
        <x-slot:actions>
            <a href="{{ route('lms.admin.open') }}" class="scm-btn-primary">{{ __('Open a semester') }}</a>
            <a href="{{ route('lms.admin.imports') }}" class="scm-btn-ghost">{{ __('Imports') }}</a>
        </x-slot:actions>
    </x-lms.header>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-[minmax(0,1fr)_340px] lg:px-8">
        <section class="min-w-0">
            @include('admin.partials.flash')

            <form method="GET" action="{{ route('lms.admin.index') }}" class="flex flex-wrap items-center gap-2 text-sm" aria-label="{{ __('Filter courses') }}">
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('Search code or title') }}" class="{{ $select }} min-w-48 flex-1" aria-label="{{ __('Search code or title') }}">
                <select name="intake" onchange="this.form.submit()" class="{{ $select }}" aria-label="{{ __('Intake') }}">
                    <option value="">{{ __('All courses') }}</option>
                    <option value="subjects" @selected($filters['intake'] === 'subjects')>{{ __('Study plan subjects only') }}</option>
                    @foreach ($intakes as $intake)
                        <option value="{{ $intake->id }}" @selected($filters['intake'] === $intake->id)>{{ $intake->code }}</option>
                    @endforeach
                </select>
                <select name="semester" onchange="this.form.submit()" class="{{ $select }}" aria-label="{{ __('Semester') }}">
                    <option value="">{{ __('All semesters') }}</option>
                    @foreach ($semesters as $semester)
                        <option value="{{ $semester->id }}" @selected($filters['semester'] === $semester->id)>{{ $semester->label() }}</option>
                    @endforeach
                </select>
                <select name="program" onchange="this.form.submit()" class="{{ $select }} max-w-64" aria-label="{{ __('Program') }}">
                    <option value="">{{ __('All programs') }}</option>
                    @foreach ($programs as $program)
                        <option value="{{ $program->id }}" @selected($filters['program'] === $program->id)>{{ $program->label() }}</option>
                    @endforeach
                </select>
                <select name="type" onchange="this.form.submit()" class="{{ $select }}" aria-label="{{ __('Requirement type') }}">
                    <option value="">{{ __('All requirement types') }}</option>
                    @foreach (\App\Models\Lms\Course::requirementOptions() as $key => $label)
                        <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="scm-btn-ghost !py-1.5">{{ __('Search') }}</button>
            </form>

            <form id="bulk-status" method="POST" action="{{ route('lms.admin.status') }}" class="mt-5 flex flex-wrap items-center gap-3 text-sm">
                @csrf
                <span class="text-dust">{{ trans_choice('{0} No courses match.|{1} 1 course|[2,*] :count courses', $courses->total(), ['count' => $courses->total()]) }}</span>
                @if ($courses->isNotEmpty())
                    <span class="ms-auto flex flex-wrap items-center gap-2">
                        <button type="button" class="underline decoration-signal underline-offset-4"
                            onclick="const boxes = document.querySelectorAll('input[form=bulk-status][name=\'course_ids[]\']'); const all = [...boxes].every(b => b.checked); boxes.forEach(b => b.checked = ! all)">{{ __('Tick all on this page') }}</button>
                        <button type="submit" name="status" value="published" class="scm-btn-primary !py-1.5">{{ __('Publish selected') }}</button>
                        <button type="submit" name="status" value="draft" class="scm-btn-ghost !py-1.5">{{ __('Back to draft') }}</button>
                    </span>
                @endif
            </form>
            @error('course_ids') <p role="alert" class="mt-2 text-sm text-signal-600">{{ $message }}</p> @enderror
            <ul class="mt-3 divide-y divide-paper-200 overflow-hidden rounded-3xl bg-paper-50 ring-1 ring-paper-200 dark:divide-ink-700 dark:bg-ink-800 dark:ring-ink-700">
                @forelse ($courses as $course)
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-6 py-4 transition hover:bg-paper-100 dark:hover:bg-ink-700">
                        <input type="checkbox" form="bulk-status" name="course_ids[]" value="{{ $course->id }}" class="size-4 rounded accent-signal" aria-label="{{ __('Select :code', ['code' => $course->code]) }}">
                        <a href="{{ route('lms.course', $course) }}" class="flex min-w-0 flex-1 flex-wrap items-center gap-x-4 gap-y-1">
                            <span class="scm-label w-40 shrink-0 truncate text-signal" dir="ltr">{{ $course->code }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-medium" dir="{{ $course->translatedDirection('title') }}">{{ $course->translated('title') }}
                                    @if ($course->semester) <span class="ms-2 rounded-full bg-signal/10 px-2 py-0.5 text-xs font-normal text-signal" dir="ltr">{{ $course->semester->code }}</span>@endif
                                </span>
                                <span class="text-sm text-dust">{{ $course->placementLabel() }}@if (! is_null($course->credit_hours)) · <span dir="ltr">{{ trans_choice('{0} 0 credit hours|{1} 1 credit hour|[2,*] :count credit hours', $course->credit_hours, ['count' => $course->credit_hours]) }}</span>@endif</span>
                            </span>
                        </a>
                        <span class="text-sm text-dust">{{ $course->isSubject() ? __('Subject') : __(':s students · :i instructors', ['s' => $course->students_count, 'i' => $course->instructors_count]) }}</span>
                        @if ($course->isPublished())
                            <span class="rounded-full bg-signal/10 px-3 py-1 text-xs text-signal">{{ __('Published') }}</span>
                        @else
                            <span class="rounded-full bg-paper-200 px-3 py-1 text-xs dark:bg-ink-700">{{ __('Draft') }}</span>
                        @endif
                        <a href="{{ route('lms.admin.course', $course) }}" class="text-sm underline decoration-signal underline-offset-4">{{ __('Settings') }}</a>
                    </li>
                @empty
                    <li class="px-6 py-10 text-center text-dust">
                        @if ($filters['semester'] || is_int($filters['intake']))
                            <p>{{ __('No courses have been opened for this semester or intake yet. The study plan subjects belong to no semester; opening a semester makes each intake\'s courses from them.') }}</p>
                            <a href="{{ route('lms.admin.open', array_filter(['semester' => $filters['semester'], 'intake' => is_int($filters['intake']) ? $filters['intake'] : null])) }}" class="scm-btn-primary mt-4 inline-flex">{{ __('Open a semester') }}</a>
                        @else
                            {{ __('No courses match.') }}
                        @endif
                    </li>
                @endforelse
            </ul>
            <div class="mt-6">{{ $courses->links() }}</div>
        </section>

        <aside>
            <x-academy.panel :title="__('New course')">
                <form method="POST" action="{{ route('lms.admin.store') }}" class="space-y-4">
                    @csrf
                    @include('lms.admin.course-fields', ['course' => null])
                    <button type="submit" class="scm-btn-primary w-full">{{ __('Create') }}</button>
                </form>
            </x-academy.panel>
        </aside>
    </div>
@endsection
