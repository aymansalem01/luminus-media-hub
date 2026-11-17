{{-- The course title with its tab bar, shared by every page inside a course. --}}
<x-lms.header :title="$course->translated('title')" :eyebrow="$course->code.($course->intake && ! str_starts_with($course->code, $course->intake) ? ' · '.$course->intake : '').($course->semester ? ' · '.$course->semester->code : '')" :back="route('lms.courses')" :back-label="__('My Courses')">
    @isset($actions) <x-slot:actions>{{ $actions }}</x-slot:actions> @endisset
    <x-lms.course-tabs :course="$course" :can-teach="$canTeach" />
</x-lms.header>
