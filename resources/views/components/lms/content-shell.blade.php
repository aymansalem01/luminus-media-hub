@props(['course', 'canTeach' => false, 'activeLesson' => null, 'activeTopic' => null])

@php
    // One icon per kind of item, like file icons in a file explorer.
    $icons = [
        'page' => 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h5',
        'file' => 'M6 3h9l4 4v14H6zM14 3v5h5',
        'video' => 'M15 10l5-3v10l-5-3zM3 6h12v12H3z',
        'image' => 'M3 5h18v14H3zM3 16l5-5 4 4 3-3 6 6M8.5 9.5a1 1 0 100-2 1 1 0 000 2z',
        'audio' => 'M9 18V5l11-2v13M9 18a3 3 0 11-6 0 3 3 0 016 0zM20 16a3 3 0 11-6 0 3 3 0 016 0z',
        'link' => 'M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1',
        'drawing' => 'M4 20l4-1L19 8l-3-3L5 16zM14 7l3 3',
        'folder' => 'M3 6h6l2 2h10v11H3z',
        'folder-open' => 'M3 19V6h6l2 2h9v3M3 19l3-8h16l-3 8z',
    ];
    $row = 'flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm transition';
@endphp

@include('lms.partials.course-header')

<div class="mx-auto grid max-w-7xl gap-6 px-4 py-6 sm:px-6 lg:grid-cols-[300px_minmax(0,1fr)] lg:px-8">
    {{-- ── The tree: lessons are folders, their items sit inside ── --}}
    <aside class="lg:sticky lg:top-4 lg:max-h-[calc(100vh-2rem)] lg:self-start lg:overflow-y-auto">
        <nav class="rounded-2xl bg-paper-50 p-3 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700" aria-label="{{ __('Content') }}">
            <a href="{{ route('lms.course.content', $course) }}" @class([$row, 'font-medium', 'bg-signal/10 text-signal' => ! $activeLesson, 'hover:bg-paper-100 dark:hover:bg-ink-700' => $activeLesson])>
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icons['folder-open'] }}"/></svg>
                <span class="min-w-0 truncate" dir="{{ $course->translatedDirection('title') }}">{{ $course->translated('title') }}</span>
            </a>

            <div class="mt-2 space-y-0.5 border-t border-paper-200 pt-2 dark:border-ink-700">
                @forelse ($course->lessons as $lesson)
                    @php($isOpen = $activeLesson && $activeLesson->is($lesson))
                    <details @if ($isOpen) open @endif class="group/lesson">
                        <summary @class([$row, 'cursor-pointer list-none', 'bg-signal/10 font-medium' => $isOpen && ! $activeTopic, 'hover:bg-paper-100 dark:hover:bg-ink-700' => ! ($isOpen && ! $activeTopic)])>
                            <svg class="size-3 shrink-0 text-dust transition group-open/lesson:rotate-90 rtl:-scale-x-100 rtl:group-open/lesson:rotate-90" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                            <svg class="size-4 shrink-0 text-signal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icons['folder'] }}"/></svg>
                            <a href="{{ route('lms.lesson', [$course, $lesson]) }}" class="min-w-0 flex-1 truncate hover:text-signal" dir="auto">{{ $lesson->translated('title') }}</a>
                            <span class="scm-label text-dust" dir="ltr">{{ $lesson->topics->count() }}</span>
                            @if ($canTeach)
                                <a href="{{ route('lms.lesson', [$course, $lesson]) }}" class="text-dust hover:text-signal" title="{{ __('Edit lesson') }}" aria-label="{{ __('Edit lesson') }}">
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" aria-hidden="true"><path d="M4 20l4-1L19 8l-3-3L5 16zM14 7l3 3"/></svg>
                                </a>
                            @endif
                        </summary>
                        <ul class="ms-5 space-y-0.5 border-s border-paper-200 ps-2 dark:border-ink-700">
                            @forelse ($lesson->topics as $topic)
                                @php($isActive = $activeTopic && $activeTopic->is($topic))
                                <li>
                                    <a href="{{ route('lms.topic', [$course, $topic]) }}" @class([$row, 'bg-signal/10 font-medium text-signal' => $isActive, 'text-dust hover:bg-paper-100 hover:text-ink dark:hover:bg-ink-700 dark:hover:text-paper' => ! $isActive]) @if ($isActive) aria-current="page" @endif>
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icons[$topic->type] ?? $icons['file'] }}"/></svg>
                                        <span class="truncate" dir="auto">{{ $topic->translated('title') }}</span>
                                    </a>
                                </li>
                            @empty
                                <li class="px-2 py-1.5 text-xs text-dust">{{ __('Empty') }}</li>
                            @endforelse
                        </ul>
                    </details>
                @empty
                    <p class="px-2 py-3 text-sm text-dust">{{ __('No content has been added yet.') }}</p>
                @endforelse
            </div>

            @if ($canTeach)
                <details class="mt-2 border-t border-paper-200 pt-2 dark:border-ink-700">
                    <summary class="{{ $row }} cursor-pointer list-none text-signal hover:bg-signal/10">+ {{ __('New Lesson') }}</summary>
                    <form method="POST" action="{{ route('lms.lessons.store', $course) }}" class="space-y-2 p-2">
                        @csrf
                        <input type="text" name="title" dir="auto" required maxlength="255" placeholder="{{ __('Lesson name') }}" aria-label="{{ __('Lesson name') }}" class="block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-ink ring-1 ring-paper-300 focus:outline-none focus:ring-2 focus:ring-signal dark:bg-ink-900 dark:text-paper dark:ring-ink-600">
                        <button type="submit" class="scm-btn-primary w-full !py-2 text-sm">{{ __('Add') }}</button>
                    </form>
                </details>
            @endif
        </nav>
    </aside>

    {{-- ── The open folder or item ── --}}
    <section class="min-w-0">
        @include('admin.partials.flash')
        @error('title') <p role="alert" class="mb-4 rounded-2xl bg-signal/10 px-5 py-3 text-sm text-signal-600">{{ $message }}</p> @enderror
        {{ $slot }}
    </section>
</div>
