@extends('layouts.lms')

@section('title', __('Class Roster').' · '.$course->translated('title'))

@section('content')
    @include('lms.partials.course-header')

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[minmax(0,1fr)_320px] lg:px-8">
        <section class="min-w-0">
            @include('admin.partials.flash')

            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-semibold">{{ __('Students') }}</h2>
                    <p class="text-sm text-dust">{{ __(':e enrolled · :w withdrawn', ['e' => $counts['enrolled'], 'w' => $counts['withdrawn']]) }}</p>
                </div>
                <nav class="flex gap-1 text-sm" aria-label="{{ __('Show') }}">
                    @foreach (['enrolled' => __('Enrolled'), 'withdrawn' => __('Withdrawn'), 'all' => __('All')] as $key => $label)
                        <a href="{{ route('lms.course.roster', [$course, 'show' => $key]) }}" @class(['rounded-full px-3 py-1.5', 'bg-ink text-paper dark:bg-paper dark:text-ink' => $filter === $key, 'ring-1 ring-paper-200 hover:ring-signal dark:ring-ink-700' => $filter !== $key])>{{ $label }}</a>
                    @endforeach
                </nav>
            </div>

            <div class="mt-5 overflow-x-auto rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                <table class="w-full text-sm">
                    <thead class="text-start text-xs text-dust">
                        <tr class="border-b border-paper-200 dark:border-ink-700">
                            <th class="px-5 py-3 text-start font-medium">{{ __('Student') }}</th>
                            <th class="hidden px-5 py-3 text-start font-medium md:table-cell">{{ __('Program') }}</th>
                            <th class="hidden px-5 py-3 text-start font-medium sm:table-cell">{{ __('Enrolled') }}</th>
                            <th class="px-5 py-3 text-end font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-paper-200 dark:divide-ink-700">
                        @forelse ($students as $student)
                            @php($withdrawn = $student->pivot->status === 'withdrawn')
                            <tr @class(['opacity-60' => $withdrawn])>
                                <td class="px-5 py-3">
                                    <x-lms.student-name :student="$student" class="font-medium" />
                                    <span class="block text-xs text-dust" dir="ltr">{{ $student->email }}</span>
                                </td>
                                <td class="hidden px-5 py-3 text-dust md:table-cell">{{ $programs->get($student->lms_program_id)?->label() ?? '—' }}</td>
                                <td class="hidden px-5 py-3 text-dust sm:table-cell">
                                    {{ $student->pivot->created_at?->translatedFormat('j M Y') }}
                                    @if ($withdrawn) <span class="ms-1 rounded-full bg-paper-200 px-2 py-0.5 text-xs dark:bg-ink-700">{{ __('Withdrawn :date', ['date' => \Illuminate\Support\Carbon::parse($student->pivot->withdrawn_at)->translatedFormat('j M Y')]) }}</span> @endif
                                </td>
                                <td class="px-5 py-3 text-end">
                                    @if ($withdrawn)
                                        <form method="POST" action="{{ route('lms.course.roster.reinstate', [$course, $student]) }}">
                                            @csrf
                                            <button type="submit" class="text-sm underline decoration-signal underline-offset-4">{{ __('Reinstate') }}</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('lms.course.roster.withdraw', [$course, $student]) }}" onsubmit="return confirm(@js(__('Withdraw :name from this course? They lose access; their work is kept.', ['name' => $student->name])))">
                                            @csrf
                                            <button type="submit" class="text-sm text-dust underline hover:text-signal">{{ __('Withdraw') }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-dust">{{ __('No students here.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <aside class="space-y-6">
            <x-academy.panel :title="__('Add a student')" :description="__('A college student\'s email or student number.')">
                <form method="POST" action="{{ route('lms.course.roster.add', $course) }}" class="space-y-3">
                    @csrf
                    <x-academy.field name="student" :label="__('Email or student number')" required maxlength="255" dir="ltr" :live="false" />
                    <button type="submit" class="scm-btn-primary w-full">{{ __('Enrol') }}</button>
                </form>
            </x-academy.panel>

            <x-academy.panel :title="__('Lecturers')">
                <ul class="space-y-2 text-sm">
                    @forelse ($course->instructors as $instructor)
                        <li><span class="font-medium">{{ $instructor->name }}</span> <span class="block text-xs text-dust" dir="ltr">{{ $instructor->email }}</span></li>
                    @empty
                        <li class="text-dust">{{ __('No lecturer yet.') }}</li>
                    @endforelse
                </ul>
                @can('administer', \App\Models\Lms\Course::class)
                    <a href="{{ route('lms.admin.course', $course) }}" class="mt-4 inline-block text-sm underline decoration-signal underline-offset-4">{{ __('Change lecturers in Settings') }}</a>
                @endcan
            </x-academy.panel>
        </aside>
    </div>
@endsection
