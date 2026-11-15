@extends('layouts.lms')

@section('title', __('Content'))

@section('content')
    <x-lms.content-shell :course="$course" :can-teach="$canTeach">
        <h2 class="font-display text-2xl font-bold" dir="{{ $course->translatedDirection('title') }}">{{ $course->translated('title') }}</h2>
        <p class="mt-1 text-sm text-dust">
            {{ trans_choice(':count lesson|:count lessons', $course->lessons->count(), ['count' => $course->lessons->count()]) }}
            · {{ trans_choice(':count item|:count items', $course->lessons->sum(fn ($lesson) => $lesson->topics->count()), ['count' => $course->lessons->sum(fn ($lesson) => $lesson->topics->count())]) }}
        </p>

        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            @forelse ($course->lessons as $lesson)
                <a href="{{ route('lms.lesson', [$course, $lesson]) }}" class="flex items-center gap-4 rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 transition hover:ring-signal dark:bg-ink-800 dark:ring-ink-700">
                    <svg class="size-9 shrink-0 text-signal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h6l2 2h10v11H3z"/></svg>
                    <span class="min-w-0">
                        <span class="block truncate font-display text-lg font-semibold" dir="auto">{{ $lesson->translated('title') }}</span>
                        <span class="text-sm text-dust">{{ trans_choice(':count item|:count items', $lesson->topics->count(), ['count' => $lesson->topics->count()]) }}</span>
                    </span>
                </a>
            @empty
                <p class="rounded-2xl bg-paper-50 px-8 py-12 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700 sm:col-span-2">
                    {{ $canTeach ? __('Start by adding a lesson from the panel beside this.') : __('No content has been added yet.') }}
                </p>
            @endforelse
        </div>

        @if ($canTeach)
            @if (session('skipped'))
                <div class="mt-6 rounded-2xl bg-signal/10 px-5 py-4 text-sm">
                    <p class="font-medium text-signal-600">{{ __('These items could not be brought in:') }}</p>
                    <ul class="mt-1 list-disc ps-5">@foreach (session('skipped') as $name) <li dir="auto">{{ $name }}</li> @endforeach</ul>
                </div>
            @endif

            <section class="mt-10 border-t border-paper-200 pt-8 dark:border-ink-700">
                <h3 class="font-display text-lg font-semibold">{{ __('Copy, export and import') }}</h3>
                <p class="mt-1 text-sm text-dust">{{ __('Move lessons between courses the same way as in Brightspace: download them as one zip, then import that zip into another course.') }}</p>

                <div class="mt-5 grid gap-4 lg:grid-cols-3">
                    <div class="rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                        <h4 class="font-medium">{{ __('Export') }}</h4>
                        <p class="mt-1 text-xs text-dust">{{ __('Every lesson with its pages, drawings and files, as one zip.') }}</p>
                        <a href="{{ route('lms.content.export', $course) }}" class="scm-btn-primary mt-4 w-full">{{ __('Download zip') }}</a>
                    </div>

                    <form method="POST" action="{{ route('lms.content.import', $course) }}" enctype="multipart/form-data" class="rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                        @csrf
                        <h4 class="font-medium">{{ __('Import') }}</h4>
                        <p class="mt-1 text-xs text-dust">{{ __('A zip exported from here or from Brightspace. Its lessons are added after the ones already here.') }}</p>
                        <input type="file" name="package" accept=".zip,application/zip" required class="mt-3 block w-full text-xs">
                        @error('package') <p class="mt-2 text-sm text-signal-600">{{ $message }}</p> @enderror
                        <button type="submit" class="scm-btn-ghost mt-3 w-full">{{ __('Import zip') }}</button>
                    </form>

                    <form method="POST" action="{{ route('lms.content.copy', $course) }}" class="rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                        @csrf
                        <h4 class="font-medium">{{ __('Copy from another course') }}</h4>
                        <p class="mt-1 text-xs text-dust">{{ __('Copies every lesson straight from a course you teach.') }}</p>
                        @if ($copySources->isEmpty())
                            <p class="mt-3 text-sm text-dust">{{ __('You have no other course with content.') }}</p>
                        @else
                            <select name="from" required class="mt-3 block w-full rounded-xl border-0 bg-white px-3 py-2 text-sm text-ink ring-1 ring-paper-300 dark:bg-ink-900 dark:text-paper dark:ring-ink-600">
                                @foreach ($copySources as $source) <option value="{{ $source->id }}">{{ $source->code }} · {{ $source->translated('title') }}</option> @endforeach
                            </select>
                            <button type="submit" class="scm-btn-ghost mt-3 w-full" onclick="return confirm(@js(__('Copy all lessons from that course into this one?')))">{{ __('Copy lessons') }}</button>
                        @endif
                    </form>
                </div>
            </section>
        @endif
    </x-lms.content-shell>
@endsection
