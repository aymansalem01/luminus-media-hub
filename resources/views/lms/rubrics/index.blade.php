@extends('layouts.lms')

@section('title', __('Rubrics'))

@php($fmt = fn ($number) => rtrim(rtrim(number_format((float) $number, 2, '.', ''), '0'), '.'))

@section('content')
    @include('lms.partials.course-header')

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @include('admin.partials.flash')

        <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
            <form method="POST" action="{{ route('lms.rubrics.import', $course) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
                @csrf
                <label class="text-sm">
                    <span class="mb-1 block font-medium">{{ __('Import from Brightspace (.xml)') }}</span>
                    <input type="file" name="file" accept=".xml,text/xml,application/xml" required class="block text-xs">
                </label>
                <button type="submit" class="scm-btn-ghost">{{ __('Import') }}</button>
                @error('file') <p class="w-full text-sm text-signal-600">{{ $message }}</p> @enderror
            </form>
            <a href="{{ route('lms.rubrics.create', $course) }}" class="scm-btn-primary">{{ __('New rubric') }}</a>
        </div>

        @forelse ($rubrics as $rubric)
            <section class="rounded-2xl bg-paper-50 p-6 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-semibold">{{ $rubric->title }}</h2>
                        <p class="text-sm text-dust">{{ $rubric->description }}</p>
                        <p class="scm-label mt-1 text-dust" dir="ltr">{{ count($rubric->criteria) }} × {{ count($rubric->levels) }} · {{ $fmt($rubric->maxPoints()) }} {{ __('pts') }}</p>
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
                @if ($rubric->overall_levels)
                    <p class="mt-3 text-xs text-dust">
                        {{ __('Overall levels') }}:
                        @foreach (collect($rubric->overall_levels)->sortByDesc('range_start') as $level)
                            <span class="me-3">{{ $level['name'] }} <span dir="ltr">≥ {{ $fmt($level['range_start']) }}</span></span>
                        @endforeach
                    </p>
                @endif
            </section>
        @empty
            <p class="rounded-2xl bg-paper-50 px-8 py-12 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('No rubrics yet. Create one, then attach it to an assignment.') }}</p>
        @endforelse
    </div>
@endsection
