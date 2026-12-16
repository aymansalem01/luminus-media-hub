@extends('layouts.lms')

@section('title', $assignment ? __('Edit assignment') : __('New assignment'))

@section('content')
    <x-lms.header :title="$assignment ? __('Edit assignment') : __('New assignment')" :eyebrow="$course->code" :back="route('lms.assignments', $course)" :back-label="__('Assignments')" />

    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <x-academy.panel :description="__('Saving adds this assignment to the course gradebook as its own grade item.')">
            <form method="POST" enctype="multipart/form-data" class="space-y-5" action="{{ $assignment ? route('lms.assignments.update', [$course, $assignment]) : route('lms.assignments.store', $course) }}">
                @csrf
                @if ($assignment) @method('PUT') @endif
                <x-academy.field name="title" :label="__('Title')" :value="$assignment?->title" required maxlength="255" />
                <x-academy.field name="instructions" type="textarea" rows="8" :label="__('Instructions')" :value="$assignment?->instructions" />
                <x-academy.field name="attachment" type="file" :label="__('Assignment sheet (optional)')" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.zip,.jpg,.jpeg,.png,.webp,.gif,.mp3,.wav,.m4a,.mp4,.mov,.webm,.ai"
                    :hint="$assignment?->attachment_name ? __('Current file: :name. Choose a new one to replace it.', ['name' => $assignment->attachment_name]) : __('PDF, Office, images, audio, video, ZIP, or .ai. Up to 200 MB.')" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-academy.field name="due_at" type="datetime-local" :label="__('Due date')" :value="$assignment?->due_at?->format('Y-m-d\TH:i')" dir="ltr" />
                    <x-academy.field name="max_score" type="number" :label="__('Maximum score')" :value="$assignment ? rtrim(rtrim(number_format($assignment->max_score, 2, '.', ''), '0'), '.') : 100" dir="ltr" required min="1" max="1000" step="0.01" />
                </div>
                <x-academy.field name="rubric_id" type="select" :label="__('Rubric')" :value="$assignment?->rubric_id"
                    :hint="__('Optional. Create rubrics in the Rubrics tab.')"
                    :options="['' => __('No rubric')] + $rubrics->pluck('title', 'id')->all()" />
                <x-academy.field name="status" type="select" :label="__('Status')" :value="$assignment?->status ?? 'published'"
                    :options="['published' => __('Published - students can see it'), 'draft' => __('Draft - hidden from students')]" />
                <button type="submit" class="scm-btn-primary w-full !py-3">{{ __('Save') }}</button>
            </form>
        </x-academy.panel>

        @if ($assignment)
            <form method="POST" action="{{ route('lms.assignments.destroy', [$course, $assignment]) }}" class="mt-6 text-end" onsubmit="return confirm(@js(__('Delete this assignment, its submissions and its grades?')))">
                @csrf @method('DELETE')
                <button type="submit" class="scm-btn-ghost hover:!border-signal hover:text-signal-600">{{ __('Delete assignment') }}</button>
            </form>
        @endif
    </div>
@endsection