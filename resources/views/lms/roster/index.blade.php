@extends('layouts.lms')

@section('title', __('Class Roster'))

@section('content')
    <x-lms.header :title="__('Class Roster')" :eyebrow="__('School LMS')">
        <x-slot:description>{{ __('Everyone enrolled in the courses you teach. Open a course to add, withdraw or reinstate students.') }}</x-slot:description>
    </x-lms.header>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <form method="GET" action="{{ route('lms.roster') }}" class="flex flex-wrap items-center gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Search name, student number or email') }}" aria-label="{{ __('Search name, student number or email') }}"
                class="min-w-64 flex-1 rounded-full border-0 bg-paper-50 px-4 py-2 text-sm ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
            <button type="submit" class="scm-btn-ghost">{{ __('Search') }}</button>
        </form>

        <p class="mt-5 text-sm text-dust">{{ trans_choice('{0} No students.|{1} 1 student|[2,*] :count students', $students->total(), ['count' => $students->total()]) }}</p>

        <div class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($students as $student)
                <div class="flex flex-col gap-2 rounded-2xl bg-paper-50 p-4 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <a href="{{ route('lms.portfolio.show', $student) }}" class="hover:text-signal" title="{{ __('Portfolio') }}"><x-lms.student-name :student="$student" class="font-medium" /></a>
                    <p class="text-xs text-dust">
                        {{ $programs->get($student->lms_program_id)?->label() ?? __('No program') }}
                        @if ($intake = $intakes->get($student->lms_intake_id)) · <span dir="ltr">{{ $intake->code }}</span> @endif
                    </p>
                    <div class="mt-auto flex flex-wrap gap-1">
                        @foreach ($courses->get($student->id, collect()) as $course)
                            <a href="{{ route('lms.course.roster', $course->id) }}" class="rounded-full bg-signal/10 px-2 py-0.5 text-xs text-signal hover:bg-signal/20" dir="ltr">{{ $course->code }}</a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6">{{ $students->links() }}</div>
    </div>
@endsection
