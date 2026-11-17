@extends('layouts.lms')

@section('title', __('Discussions'))

@section('content')
    @include('lms.partials.course-header')

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[minmax(0,1fr)_360px] lg:px-8">
        <section class="space-y-6">
            @include('admin.partials.flash')

            @foreach ([[__('Pinned'), $pinned], [__('Topics'), $regular]] as [$heading, $topics])
                @if ($topics->isNotEmpty() || $heading === __('Topics'))
                    <div>
                        <h2 class="scm-label mb-3 text-dust">{{ $heading }}</h2>
                        <ul class="divide-y divide-paper-200 overflow-hidden rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:divide-ink-700 dark:bg-ink-800 dark:ring-ink-700">
                            @forelse ($topics as $topic)
                                <li>
                                    <a href="{{ route('lms.discussions.show', [$course, $topic]) }}" class="flex items-center gap-4 px-5 py-4 transition hover:bg-paper-100 dark:hover:bg-ink-700">
                                        <span @class(['flex size-10 shrink-0 items-center justify-center rounded-xl', 'bg-amber-400/20 text-amber-500' => $topic->is_pinned, 'bg-signal/10 text-signal' => ! $topic->is_pinned])>
                                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="flex items-center gap-2">
                                                <span class="truncate font-medium" dir="auto">{{ $topic->title }}</span>
                                                @if ($topic->is_locked) <span class="shrink-0 rounded-full bg-paper-200 px-2 py-0.5 text-xs dark:bg-ink-700">{{ __('Locked') }}</span> @endif
                                            </span>
                                            <span class="block truncate text-sm text-dust">{{ $topic->author?->name }} · <span dir="ltr">{{ ($topic->last_activity_at ?? $topic->created_at)->diffForHumans() }}</span></span>
                                        </span>
                                        <span class="scm-label shrink-0 text-dust">{{ trans_choice(':count reply|:count replies', $topic->replies_count, ['count' => $topic->replies_count]) }}</span>
                                    </a>
                                </li>
                            @empty
                                <li class="px-5 py-12 text-center text-dust">{{ __('No discussions yet. Start the first one.') }}</li>
                            @endforelse
                        </ul>
                    </div>
                @endif
            @endforeach
        </section>

        <aside>
            <x-academy.panel :title="__('Start a discussion')">
                <form method="POST" action="{{ route('lms.discussions.store', $course) }}" class="space-y-4">
                    @csrf
                    <x-academy.field name="title" :label="__('Title')" dir="auto" required maxlength="255" />
                    <x-academy.field name="body" type="textarea" rows="6" :label="__('Message')" dir="auto" required maxlength="20000" />
                    <button type="submit" class="scm-btn-primary w-full">{{ __('Post') }}</button>
                </form>
            </x-academy.panel>
        </aside>
    </div>
@endsection
