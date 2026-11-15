@extends('layouts.lms')

@section('title', __('Rubrics'))

@section('content')
    @include('lms.partials.course-header')

    <div class="mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @include('admin.partials.flash')

        <div class="flex justify-end">
            <a href="{{ route('lms.rubrics.create', $course) }}" class="scm-btn-primary">{{ __('New rubric') }}</a>
        </div>

        @forelse ($rubrics as $rubric)
            <section class="rounded-2xl bg-paper-50 p-6 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-semibold">{{ $rubric->title }}</h2>
                        <p class="text-sm text-dust">{{ $rubric->description }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('lms.rubrics.edit', [$course, $rubric]) }}" class="scm-btn-ghost !px-4 !py-1.5 text-xs">{{ __('Edit') }}</a>
                        <form method="POST" action="{{ route('lms.rubrics.destroy', [$course, $rubric]) }}" onsubmit="return confirm(@js(__('Delete this rubric?')))">
                            @csrf @method('DELETE')
                            <button type="submit" class="scm-btn-ghost !px-4 !py-1.5 text-xs hover:!border-signal hover:text-signal-600">{{ __('Delete') }}</button>
                        </form>
                    </div>
                </div>
                <x-lms.rubric :rubric="$rubric" />
            </section>
        @empty
            <p class="rounded-2xl bg-paper-50 px-8 py-12 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('No rubrics yet. Create one, then attach it to an assignment.') }}</p>
        @endforelse
    </div>
@endsection
