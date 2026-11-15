@extends('layouts.lms')

@section('title', __('Course Admin'))

@section('content')
    @include('lms.partials.course-header')

    <div class="mx-auto max-w-7xl space-y-10 px-4 py-8 sm:px-6 lg:px-8">
        @include('admin.partials.flash')

        @if (session('skipped'))
            <div class="rounded-2xl bg-signal/10 px-5 py-4 text-sm">
                <p class="font-medium text-signal-600">{{ __('These items could not be brought in:') }}</p>
                <ul class="mt-1 list-disc ps-5">@foreach (session('skipped') as $name) <li dir="auto">{{ $name }}</li> @endforeach</ul>
            </div>
        @endif

        {{-- Course structure: export, import, copy --}}
        <section>
            <h2 class="scm-label text-dust">{{ __('Course Structure') }}</h2>
            <p class="mt-2 max-w-3xl text-sm text-dust">{{ __('Move lessons between courses the same way as in Brightspace: download them as one zip, then import that zip into another course.') }}</p>

            <div class="mt-5 grid gap-4 lg:grid-cols-3">
                <div class="rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <h3 class="font-medium">{{ __('Export') }}</h3>
                    <p class="mt-1 text-xs text-dust">{{ __('Every lesson with its pages, drawings and files, as one zip.') }}</p>
                    <a href="{{ route('lms.content.export', $course) }}" class="scm-btn-primary mt-4 w-full">{{ __('Download zip') }}</a>
                </div>

                <form method="POST" action="{{ route('lms.content.import', $course) }}" enctype="multipart/form-data" class="rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    @csrf
                    <h3 class="font-medium">{{ __('Import') }}</h3>
                    <p class="mt-1 text-xs text-dust">{{ __('A zip exported from here or from Brightspace. Its lessons are added after the ones already here.') }}</p>
                    <input type="file" name="package" accept=".zip,application/zip" required class="mt-3 block w-full text-xs">
                    @error('package') <p class="mt-2 text-sm text-signal-600">{{ $message }}</p> @enderror
                    <button type="submit" class="scm-btn-ghost mt-3 w-full">{{ __('Import zip') }}</button>
                </form>

                <form method="POST" action="{{ route('lms.content.copy', $course) }}" class="rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    @csrf
                    <h3 class="font-medium">{{ __('Copy from another course') }}</h3>
                    <p class="mt-1 text-xs text-dust">{{ __('Copies every lesson straight from a course you teach.') }}</p>
                    @if ($copySources->isEmpty())
                        <p class="mt-3 text-sm text-dust">{{ __('You have no other course with content.') }}</p>
                    @else
                        <select name="from" required aria-label="{{ __('Copy from another course') }}" class="mt-3 block w-full rounded-xl border-0 bg-white px-3 py-2 text-sm text-ink ring-1 ring-paper-300 dark:bg-ink-900 dark:text-paper dark:ring-ink-600">
                            @foreach ($copySources as $source) <option value="{{ $source->id }}">{{ $source->code }} · {{ $source->translated('title') }}</option> @endforeach
                        </select>
                        <button type="submit" class="scm-btn-ghost mt-3 w-full" onclick="return confirm(@js(__('Copy all lessons from that course into this one?')))">{{ __('Copy lessons') }}</button>
                    @endif
                </form>
            </div>
        </section>

        @can('administer', \App\Models\Lms\Course::class)
            {{-- Administrators only --}}
            <section>
                <h2 class="scm-label text-dust">{{ __('Course settings') }}</h2>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <p class="text-sm text-dust">{{ __('Course name and code, its program, its instructors and its enrolled students.') }}</p>
                    <a href="{{ route('lms.admin.course', $course) }}" class="scm-btn-ghost">{{ __('Open course settings') }}</a>
                </div>
            </section>
        @endcan
    </div>
@endsection
