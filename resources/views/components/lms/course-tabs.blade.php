@props(['course', 'canTeach' => false])

@if ($course->hasEnded())
    <p class="mb-4 w-fit rounded-full bg-white/10 px-4 py-1.5 text-sm text-paper">
        {{ $canTeach
            ? __('Semester :code has ended. Students can read this course but can no longer submit or post.', ['code' => $course->semester->code])
            : __('Semester :code has ended. This course is read-only now.', ['code' => $course->semester->code]) }}
    </p>
@endif

@php
    // [label, route name or null when the page is not built yet, route pattern]
    $tabs = [
        [__('Overview'), 'lms.course', 'lms.course'],
        [__('Content'), 'lms.course.content', ['lms.course.content', 'lms.lesson', 'lms.topic', 'lms.topics.*']],
        [__('Assignments'), 'lms.assignments', ['lms.assignments', 'lms.assignments.*', 'lms.assignment']],
        [__('Live Sessions'), 'lms.course.live', 'lms.course.live'],
        [__('Quizzes'), 'lms.quizzes', ['lms.quizzes', 'lms.quizzes.*', 'lms.quiz']],
        [__('Discussions'), 'lms.discussions', ['lms.discussions', 'lms.discussions.*']],
    ];
    if (! $canTeach) {
        $tabs[] = [__('My Grades'), 'lms.grades', 'lms.grades'];
    }
    if ($canTeach) {
        array_push($tabs,
            [__('Rubrics'), 'lms.rubrics', ['lms.rubrics', 'lms.rubrics.*']],
            [__('Grading'), 'lms.grading', 'lms.grading'],
            [__('Progress'), 'lms.course.progress', 'lms.course.progress'],
            [__('Class Roster'), 'lms.course.roster', 'lms.course.roster*'],
            [__('Course Admin'), 'lms.course.admin', 'lms.course.admin'],
        );
    }
@endphp

<nav class="-mb-8 mt-6 flex gap-1 overflow-x-auto pb-px text-sm" aria-label="{{ $course->translated('title') }}">
    @foreach ($tabs as [$label, $route, $pattern])
        @if ($route)
            @php($active = request()->routeIs($pattern))
            <a href="{{ route($route, $course) }}" @class(['whitespace-nowrap border-b-2 px-4 py-3 transition', 'border-signal font-medium text-ink dark:text-paper' => $active, 'border-transparent text-dust hover:text-ink dark:hover:text-paper' => ! $active]) @if ($active) aria-current="page" @endif>{{ $label }}</a>
        @else
            <span class="flex cursor-default items-center gap-2 whitespace-nowrap border-b-2 border-transparent px-4 py-3 text-dust/60">{{ $label }}<span class="rounded-full bg-paper-200 px-2 py-0.5 text-[10px] dark:bg-ink-700">{{ __('Soon') }}</span></span>
        @endif
    @endforeach
</nav>
