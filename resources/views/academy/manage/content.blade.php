@extends('layouts.academy')

@section('title', __('Modules and lessons'))

@php $lessonTotal = $course->allLessons()->count(); @endphp

@section('content')
    <x-academy.page-header :title="$course->translated('title')" :eyebrow="__('Modules and lessons')" :back="route('academy.manage.index')" :back-label="__('Courses')">
        <x-slot:description>
            {{ trans_choice(':count module|:count modules', $course->modules->count(), ['count' => $course->modules->count()]) }}
            · {{ trans_choice(':count lesson|:count lessons', $lessonTotal, ['count' => $lessonTotal]) }}
        </x-slot:description>
        <x-slot:actions>
            <x-academy.status-pill :status="$course->status" />
            <a href="{{ route('academy.manage.edit', $course) }}" class="scm-btn-ghost">{{ __('Details') }}</a>
            <a href="{{ route('academy.learn.course', $course) }}" class="scm-btn-ghost">{{ __('Preview as learner') }}</a>
        </x-slot:actions>
    </x-academy.page-header>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-[minmax(0,1fr)_340px] lg:px-8">
        {{-- Modules ---------------------------------------------------------- --}}
        <div class="space-y-5">
            @if ($errors->any())
                <div class="rounded-2xl bg-signal-soft px-5 py-4 text-sm text-signal-600 dark:bg-signal/10 dark:text-signal" role="alert">
                    {{ __('Something needs fixing — see the highlighted fields below.') }}
                </div>
            @endif

            @forelse ($course->modules as $module)
                @php
                    $lessonFormIsLive = old('form') === 'lesson' && (int) old('module_id') === $module->id;
                    $moduleFormIsLive = old('form') === 'module' && (int) old('module_id') === $module->id;
                @endphp
                <section class="overflow-hidden rounded-3xl bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700" aria-labelledby="module-{{ $module->id }}-title">
                    <header class="flex flex-wrap items-center gap-4 p-5 sm:p-6">
                        <span class="font-display text-2xl font-bold text-signal" dir="ltr">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <div class="min-w-0 flex-1">
                            <h2 id="module-{{ $module->id }}-title" class="font-display text-lg font-semibold">{{ $module->title_ar }}</h2>
                            @if ($module->title_en)
                                <p class="text-sm text-dust" dir="ltr">{{ $module->title_en }}</p>
                            @endif
                        </div>

                        <div class="flex items-center gap-1">
                            @unless ($loop->first)
                                <form method="POST" action="{{ route('academy.manage.modules.move', [$course, $module]) }}">
                                    @csrf
                                    <input type="hidden" name="direction" value="up">
                                    <button type="submit" class="flex size-9 items-center justify-center rounded-full text-dust hover:bg-paper-200 hover:text-ink dark:hover:bg-ink-700 dark:hover:text-paper" title="{{ __('Move up') }}">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" aria-hidden="true"><path d="M12 19V5m-6 6l6-6 6 6"/></svg>
                                        <span class="sr-only">{{ __('Move up') }}</span>
                                    </button>
                                </form>
                            @endunless
                            @unless ($loop->last)
                                <form method="POST" action="{{ route('academy.manage.modules.move', [$course, $module]) }}">
                                    @csrf
                                    <input type="hidden" name="direction" value="down">
                                    <button type="submit" class="flex size-9 items-center justify-center rounded-full text-dust hover:bg-paper-200 hover:text-ink dark:hover:bg-ink-700 dark:hover:text-paper" title="{{ __('Move down') }}">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" aria-hidden="true"><path d="M12 5v14m6-6l-6 6-6-6"/></svg>
                                        <span class="sr-only">{{ __('Move down') }}</span>
                                    </button>
                                </form>
                            @endunless
                            @if ($module->lessons->isEmpty())
                                <form method="POST" action="{{ route('academy.manage.modules.destroy', [$course, $module]) }}" onsubmit="return confirm(@js(__('Delete this empty module?')))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="flex size-9 items-center justify-center rounded-full text-dust hover:bg-signal-soft hover:text-signal-600 dark:hover:bg-signal/10" title="{{ __('Delete module') }}">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 12a2 2 0 002 2h6a2 2 0 002-2l1-12M9 7V4h6v3"/></svg>
                                        <span class="sr-only">{{ __('Delete module') }}</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </header>

                    {{-- Lessons --}}
                    @if ($module->lessons->isNotEmpty())
                        <ol class="divide-y divide-paper-200 border-t border-paper-200 dark:divide-ink-700 dark:border-ink-700">
                            @foreach ($module->lessons as $lesson)
                                @php $extension = $lesson->file_original_name ? strtolower(pathinfo($lesson->file_original_name, PATHINFO_EXTENSION)) : null; @endphp
                                <li class="flex flex-wrap items-center gap-4 px-5 py-3.5 sm:px-6">
                                    <span class="scm-label w-6 text-dust" dir="ltr">{{ $loop->iteration }}</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium leading-snug">{{ $lesson->title_ar }}</p>
                                        @if ($lesson->title_en)
                                            <p class="text-xs text-dust" dir="ltr">{{ $lesson->title_en }}</p>
                                        @endif
                                    </div>
                                    @if ($lesson->isLiveSession())
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-signal px-2.5 py-1 text-[11px] font-medium text-white">
                                            <span class="size-1.5 rounded-full bg-white" aria-hidden="true"></span>
                                            {{ __('Live') }}@if ($lesson->localSessionStart()) <span dir="ltr">· {{ $lesson->localSessionStart()->format('M j, H:i') }}</span>@endif
                                        </span>
                                    @endif
                                    @if ($lesson->hasAttachment())
                                        <a href="{{ route('academy.manage.lessons.download', [$course, $lesson]) }}" class="rounded-full bg-ink px-2.5 py-1 font-mono text-[10px] font-medium uppercase tracking-wider text-paper hover:bg-ink-700 dark:bg-paper dark:text-ink" dir="ltr" title="{{ $lesson->downloadName() }}">
                                            {{ $extension ?: 'file' }}
                                        </a>
                                    @elseif (blank($lesson->content_ar) && blank($lesson->content_en) && ! $lesson->isLiveSession())
                                        <span class="rounded-full bg-signal-soft px-2.5 py-1 text-[11px] text-signal-600 dark:bg-signal/10 dark:text-signal">{{ __('Empty') }}</span>
                                    @else
                                        <span class="rounded-full bg-paper-200 px-2.5 py-1 text-[11px] text-dust dark:bg-ink-700">{{ __('Text') }}</span>
                                    @endif
                                    <a href="{{ route('academy.manage.lessons.edit', [$course, $lesson]) }}" class="scm-btn-ghost !px-4 !py-1.5 text-xs">{{ __('Edit') }}</a>
                                </li>
                            @endforeach
                        </ol>
                    @endif

                    {{-- Module actions --}}
                    <div class="grid border-t border-paper-200 sm:grid-cols-2 dark:border-ink-700">
                        <details class="group border-paper-200 sm:border-e dark:border-ink-700" @if ($lessonFormIsLive) open @endif>
                            <summary class="flex cursor-pointer list-none items-center gap-2 px-5 py-3.5 text-sm font-medium text-signal-600 hover:bg-paper-200/40 sm:px-6 dark:text-signal dark:hover:bg-ink-700/50">
                                <svg class="size-4 transition group-open:rotate-45" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                                {{ __('Add lesson') }}
                            </summary>
                        </details>
                        <details class="group" @if ($moduleFormIsLive) open @endif>
                            <summary class="flex cursor-pointer list-none items-center gap-2 px-5 py-3.5 text-sm font-medium text-dust hover:bg-paper-200/40 hover:text-ink sm:px-6 dark:hover:bg-ink-700/50 dark:hover:text-paper">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4z"/></svg>
                                {{ __('Rename module') }}
                            </summary>
                        </details>
                    </div>

                    {{-- Forms open below the action bar, full width --}}
                    <div class="hidden border-t border-paper-200 bg-white p-5 sm:p-6 dark:border-ink-700 dark:bg-ink-900" data-panel="lesson-{{ $module->id }}">
                        <form method="POST" enctype="multipart/form-data" action="{{ route('academy.manage.lessons.store', [$course, $module]) }}" class="space-y-5">
                            @csrf
                            <input type="hidden" name="form" value="lesson">
                            <input type="hidden" name="module_id" value="{{ $module->id }}">
                            @include('academy.manage.partials.lesson-fields', ['lesson' => null, 'idPrefix' => 'new-lesson-'.$module->id, 'live' => $lessonFormIsLive])
                            <button type="submit" class="scm-btn-primary">{{ __('Save lesson') }}</button>
                        </form>
                    </div>
                    <div class="hidden border-t border-paper-200 bg-white p-5 sm:p-6 dark:border-ink-700 dark:bg-ink-900" data-panel="module-{{ $module->id }}">
                        <form method="POST" action="{{ route('academy.manage.modules.update', [$course, $module]) }}" class="space-y-5">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="form" value="module">
                            <input type="hidden" name="module_id" value="{{ $module->id }}">
                            <div class="grid gap-5 md:grid-cols-2">
                                <x-academy.field :live="$moduleFormIsLive" :id="'module-'.$module->id.'-title_ar'" name="title_ar" :label="__('Module title in Arabic')" :value="$module->title_ar" dir="rtl" required maxlength="255" />
                                <x-academy.field :live="$moduleFormIsLive" :id="'module-'.$module->id.'-title_en'" name="title_en" :label="__('Module title in English')" :value="$module->title_en" dir="ltr" maxlength="255" />
                            </div>
                            <button type="submit" class="scm-btn-primary">{{ __('Save module') }}</button>
                        </form>
                    </div>
                </section>
            @empty
                <div class="scm-frame rounded-3xl bg-paper-50 px-8 py-16 text-center ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <p class="scm-label text-dust">{{ __('Standby') }}</p>
                    <p class="mt-3 font-display text-xl font-semibold">{{ __('Add the first module to start building this course.') }}</p>
                </div>
            @endforelse
        </div>

        {{-- Add module ---------------------------------------------------------- --}}
        <aside>
            <x-academy.panel :title="__('New module')" :description="__('Modules group lessons into chapters.')" class="lg:sticky lg:top-24">
                <form method="POST" action="{{ route('academy.manage.modules.store', $course) }}" class="space-y-5">
                    @csrf
                    <input type="hidden" name="form" value="new-module">
                    <x-academy.field :live="old('form') === 'new-module'" id="new-module-title_ar" name="title_ar" :label="__('Module title in Arabic')" dir="rtl" required maxlength="255" />
                    <x-academy.field :live="old('form') === 'new-module'" id="new-module-title_en" name="title_en" :label="__('Module title in English')" dir="ltr" maxlength="255" />
                    <button type="submit" class="scm-btn-primary w-full">{{ __('Add module') }}</button>
                </form>
            </x-academy.panel>
        </aside>
    </div>

    <script>
        // Each module's "Add lesson" / "Rename" toggles open one full-width panel below the action bar.
        document.querySelectorAll('section[aria-labelledby^="module-"]').forEach((section) => {
            const [lessonToggle, moduleToggle] = section.querySelectorAll(':scope > div > details');
            const lessonPanel = section.querySelector('[data-panel^="lesson-"]');
            const modulePanel = section.querySelector('[data-panel^="module-"]');

            const sync = () => {
                lessonPanel.classList.toggle('hidden', ! lessonToggle.open);
                modulePanel.classList.toggle('hidden', ! moduleToggle.open);
            };

            lessonToggle.addEventListener('toggle', () => { if (lessonToggle.open) moduleToggle.open = false; sync(); });
            moduleToggle.addEventListener('toggle', () => { if (moduleToggle.open) lessonToggle.open = false; sync(); });
            sync();
        });
    </script>
@endsection
