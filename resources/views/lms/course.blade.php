@extends('layouts.academy')

@section('title', $course->translated('title'))

@section('content')
    <x-academy.page-header :title="$course->translated('title')" :eyebrow="$course->code" :back="route('lms.home')" :back-label="__('My courses')">
        <x-slot:description>
            {{ $course->translated('description') }}
            @if ($course->instructors->isNotEmpty())
                <span class="mt-2 block text-sm">{{ __('Instructors') }}: {{ $course->instructors->pluck('name')->join('، ') }}</span>
            @endif
        </x-slot:description>
        @can('administer', \App\Models\Lms\Course::class)
            <x-slot:actions><a href="{{ route('lms.admin.course', $course) }}" class="scm-btn-ghost">{{ __('Course settings') }}</a></x-slot:actions>
        @endcan
    </x-academy.page-header>

    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-10 sm:px-6 lg:grid-cols-[minmax(0,1fr)_380px] lg:px-8">
        {{-- Content --}}
        <section aria-labelledby="content-heading">
            @include('admin.partials.flash')
            <h2 id="content-heading" class="font-display text-lg font-semibold">{{ __('Course content') }}</h2>

            @forelse ($course->lessons as $lesson)
                <div class="mt-5 overflow-hidden rounded-3xl bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4">
                        <h3 class="font-display text-lg font-semibold" dir="{{ $lesson->translatedDirection('title') }}">{{ $lesson->translated('title') }}</h3>
                        @if ($canTeach)
                            <div class="flex items-center gap-2">
                                <a href="{{ route('lms.topics.create', [$course, $lesson]) }}" class="scm-btn-ghost !px-4 !py-1.5 text-xs">{{ __('Add topic') }}</a>
                                <form method="POST" action="{{ route('lms.lessons.destroy', [$course, $lesson]) }}" onsubmit="return confirm(@js(__('Delete this lesson and all its topics?')))">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="scm-btn-ghost !px-4 !py-1.5 text-xs hover:!border-signal hover:text-signal-600">{{ __('Delete') }}</button>
                                </form>
                            </div>
                        @endif
                    </div>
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
                <p class="mt-5 rounded-3xl bg-paper-50 px-8 py-12 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('No content has been added yet.') }}</p>
            @endforelse

            @if ($canTeach)
                <x-academy.panel :title="__('Add a lesson')" class="mt-6">
                    <form method="POST" action="{{ route('lms.lessons.store', $course) }}" class="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                        @csrf
                        <x-academy.field name="title_ar" :label="__('Title in Arabic')" dir="rtl" required maxlength="255" />
                        <x-academy.field name="title_en" :label="__('Title in English')" dir="ltr" required maxlength="255" />
                        <button type="submit" class="scm-btn-primary">{{ __('Add') }}</button>
                    </form>
                </x-academy.panel>
            @endif
        </section>

        {{-- Live classes --}}
        <aside aria-labelledby="live-heading">
            <h2 id="live-heading" class="font-display text-lg font-semibold">{{ __('Live classes') }}</h2>

            @forelse ($course->liveSessions as $session)
                <div class="mt-4 rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <p class="scm-label text-dust" dir="ltr">{{ $session->starts_at->format('D j M Y · H:i') }} · {{ $session->duration_minutes }}′</p>
                    <p class="mt-1 font-medium">{{ $session->title }}</p>
                    <div class="mt-4 flex flex-wrap items-center gap-2">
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
                <p class="mt-4 text-sm text-dust">{{ __('No live classes scheduled.') }}</p>
            @endforelse

            @if ($canTeach)
                <x-academy.panel :title="__('Schedule a live class')" :description="__('Paste the meeting link from Zoom, Teams or Google Meet.')" class="mt-6">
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
            @endif
        </aside>
    </div>
@endsection
