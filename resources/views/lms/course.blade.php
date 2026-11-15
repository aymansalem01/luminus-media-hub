@extends('layouts.lms')

@section('title', $course->translated('title'))

@section('content')
    <x-lms.header :title="$course->translated('title')" :eyebrow="$course->code.($course->program ? ' · '.$course->program->translated('name') : '')" :back="route('lms.courses')" :back-label="__('My Courses')">
        <x-lms.course-tabs :course="$course" :can-teach="$canTeach" />
    </x-lms.header>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @include('admin.partials.flash')

        {{-- ── Overview: what the course is, and its content to read ── --}}
        @if ($tab === 'overview')
            <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_320px]">
                <section>
                    <h2 class="font-display text-lg font-semibold">{{ __('Content') }}</h2>
                    @forelse ($course->lessons as $lesson)
                        <div class="mt-5 overflow-hidden rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                            <h3 class="px-6 py-4 font-display text-lg font-semibold" dir="{{ $lesson->translatedDirection('title') }}">{{ $lesson->translated('title') }}</h3>
                            <ul class="divide-y divide-paper-200 border-t border-paper-200 dark:divide-ink-700 dark:border-ink-700">
                                @forelse ($lesson->topics as $topic)
                                    <li>
                                        <a href="{{ route('lms.topic', [$course, $topic]) }}" class="flex items-center justify-between gap-4 px-6 py-3 transition hover:bg-paper-100 dark:hover:bg-ink-700">
                                            <span dir="{{ $topic->translatedDirection('title') }}">{{ $topic->translated('title') }}</span>
                                            <span class="flex gap-2 text-xs text-dust">
                                                @if ($topic->video_url) <span>{{ __('Video') }}</span> @endif
                                                @if ($topic->file_path) <span>{{ __('File') }}</span> @endif
                                            </span>
                                        </a>
                                    </li>
                                @empty
                                    <li class="px-6 py-3 text-sm text-dust">{{ __('No topics yet.') }}</li>
                                @endforelse
                            </ul>
                        </div>
                    @empty
                        <p class="mt-5 rounded-2xl bg-paper-50 px-8 py-12 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('No content has been added yet.') }}</p>
                    @endforelse
                </section>

                <aside class="space-y-6">
                    @if (filled($course->translated('description')))
                        <div class="rounded-2xl bg-paper-50 p-6 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                            <h2 class="scm-label text-dust">{{ __('About this course') }}</h2>
                            <p class="mt-3 leading-relaxed" dir="{{ $course->translatedDirection('description') }}">{{ $course->translated('description') }}</p>
                        </div>
                    @endif
                    <div class="rounded-2xl bg-paper-50 p-6 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                        <h2 class="scm-label text-dust">{{ __('Instructors') }}</h2>
                        @forelse ($course->instructors as $instructor)
                            <p class="mt-3 flex items-center gap-3">
                                <span class="flex size-8 items-center justify-center rounded-full bg-ink text-xs font-semibold text-paper dark:bg-paper dark:text-ink">{{ $instructor->initials() }}</span>
                                {{ $instructor->name }}
                            </p>
                        @empty
                            <p class="mt-3 text-sm text-dust">—</p>
                        @endforelse
                    </div>
                </aside>
            </div>
        @endif

        {{-- ── Live sessions ── --}}
        @if ($tab === 'live')
            <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_380px]">
                <section class="space-y-4">
                    @forelse ($course->liveSessions as $session)
                        <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                            <div>
                                <p class="scm-label text-dust" dir="ltr">{{ $session->starts_at->format('D j M Y · H:i') }} · {{ $session->duration_minutes }}′</p>
                                <p class="mt-1 font-display text-lg font-semibold">{{ $session->title }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if (! $session->hasEnded())
                                    <a href="{{ route('lms.live.join', [$course, $session]) }}" target="_blank" rel="noopener" class="scm-btn-primary !py-2 text-sm">{{ __('Join class') }}</a>
                                @elseif ($session->recording_url)
                                    <a href="{{ $session->recording_url }}" target="_blank" rel="noopener noreferrer" class="scm-btn-ghost !py-2 text-sm">{{ __('Watch recording') }}</a>
                                @else
                                    <span class="text-sm text-dust">{{ __('Ended') }}</span>
                                @endif
                                @if ($canTeach)
                                    <form method="POST" action="{{ route('lms.live.destroy', [$course, $session]) }}" onsubmit="return confirm(@js(__('Delete this live class?')))">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="scm-btn-ghost !px-4 !py-2 text-xs hover:!border-signal hover:text-signal-600">{{ __('Delete') }}</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="rounded-2xl bg-paper-50 px-8 py-12 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('No live classes scheduled.') }}</p>
                    @endforelse
                </section>

                @if ($canTeach)
                    <aside>
                        <x-academy.panel :title="__('Schedule a live class')" :description="__('Paste the meeting link from Zoom, Teams or Google Meet.')">
                            <form method="POST" action="{{ route('lms.live.store', $course) }}" class="space-y-4">
                                @csrf
                                <x-academy.field name="title" :label="__('Title')" required maxlength="255" />
                                <x-academy.field name="starts_at" type="datetime-local" :label="__('Starts at')" dir="ltr" required />
                                <x-academy.field name="duration_minutes" type="select" :label="__('Duration')" value="60"
                                    :options="[30 => '30′', 45 => '45′', 60 => '60′', 90 => '90′', 120 => '120′', 180 => '180′']" />
                                <x-academy.field name="meeting_url" type="url" :label="__('Meeting link')" dir="ltr" required maxlength="500" placeholder="https://" />
                                <button type="submit" class="scm-btn-primary w-full">{{ __('Schedule') }}</button>
                            </form>
                        </x-academy.panel>
                    </aside>
                @endif
            </div>
        @endif

        {{-- ── Content management (instructors and admins) ── --}}
        @if ($tab === 'content')
            <div class="max-w-4xl space-y-5">
                @foreach ($course->lessons as $lesson)
                    <div class="overflow-hidden rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4">
                            <h3 class="font-display text-lg font-semibold" dir="{{ $lesson->translatedDirection('title') }}">{{ $lesson->translated('title') }}</h3>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('lms.topics.create', [$course, $lesson]) }}" class="scm-btn-ghost !px-4 !py-1.5 text-xs">{{ __('Add topic') }}</a>
                                <form method="POST" action="{{ route('lms.lessons.destroy', [$course, $lesson]) }}" onsubmit="return confirm(@js(__('Delete this lesson and all its topics?')))">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="scm-btn-ghost !px-4 !py-1.5 text-xs hover:!border-signal hover:text-signal-600">{{ __('Delete') }}</button>
                                </form>
                            </div>
                        </div>
                        <ul class="divide-y divide-paper-200 border-t border-paper-200 dark:divide-ink-700 dark:border-ink-700">
                            @forelse ($lesson->topics as $topic)
                                <li class="flex items-center justify-between gap-4 px-6 py-3">
                                    <a href="{{ route('lms.topic', [$course, $topic]) }}" class="hover:text-signal" dir="{{ $topic->translatedDirection('title') }}">{{ $topic->translated('title') }}</a>
                                    <a href="{{ route('lms.topics.edit', [$course, $topic]) }}" class="text-sm text-dust underline decoration-signal underline-offset-4">{{ __('Edit') }}</a>
                                </li>
                            @empty
                                <li class="px-6 py-3 text-sm text-dust">{{ __('No topics yet.') }}</li>
                            @endforelse
                        </ul>
                    </div>
                @endforeach

                <x-academy.panel :title="__('Add a lesson')">
                    <form method="POST" action="{{ route('lms.lessons.store', $course) }}" class="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                        @csrf
                        <x-academy.field name="title_ar" :label="__('Title in Arabic')" dir="rtl" required maxlength="255" />
                        <x-academy.field name="title_en" :label="__('Title in English')" dir="ltr" required maxlength="255" />
                        <button type="submit" class="scm-btn-primary">{{ __('Add') }}</button>
                    </form>
                </x-academy.panel>
            </div>
        @endif
    </div>
@endsection
