@props(['student'])
{{-- A student as the college lists them: student number, then name. --}}
<span {{ $attributes->class('inline-flex min-w-0 items-baseline gap-2') }}>
    @if ($student->student_number)
        <span class="scm-label shrink-0 text-dust" dir="ltr">{{ $student->student_number }}</span>
    @endif
    <span class="truncate">{{ $student->name }}</span>
</span>
