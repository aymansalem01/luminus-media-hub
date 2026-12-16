@extends('layouts.lms')

@section('title', $topic->title)

@php($me = auth()->user())

@section('content')
    @include('lms.partials.course-header')

    <div class="mx-auto max-w-4xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @include('admin.partials.flash')

        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('lms.discussions', $course) }}" class="inline-flex items-center gap-2 text-sm text-dust hover:text-signal">
                <svg class="size-4 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5m6 6l-6-6 6-6"/></svg>
                {{ __('Discussions') }}
            </a>
            <div class="flex items-center gap-2">
                @if ($canTeach)
                    @foreach (['is_pinned' => [__('Pin'), __('Unpin')], 'is_locked' => [__('Lock'), __('Unlock')]] as $field => [$on, $off])
                        <form method="POST" action="{{ route('lms.discussions.toggle', [$course, $topic]) }}">
                            @csrf <input type="hidden" name="field" value="{{ $field }}">
                            <button type="submit" class="scm-btn-ghost !px-4 !py-1.5 text-xs">{{ $topic->{$field} ? $off : $on }}</button>
                        </form>
                    @endforeach
                @endif
                @if ($canTeach || $topic->author_id === $me->id)
                    <form method="POST" action="{{ route('lms.discussions.destroy', [$course, $topic]) }}" onsubmit="return confirm(@js(__('Remove this topic and all its replies?')))">
                        @csrf @method('DELETE')
                        <button type="submit" class="scm-btn-ghost !px-4 !py-1.5 text-xs hover:!border-signal hover:text-signal-600">{{ __('Remove') }}</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- The topic --}}
        <article class="rounded-2xl bg-paper-50 p-6 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
            <h2 class="flex flex-wrap items-center gap-2 font-display text-2xl font-bold" dir="auto">
                {{ $topic->title }}
                @if ($topic->is_pinned) <span class="rounded-full bg-amber-400/20 px-2 py-0.5 text-xs font-normal text-amber-600">{{ __('Pinned') }}</span> @endif
                @if ($topic->is_locked) <span class="rounded-full bg-paper-200 px-2 py-0.5 text-xs font-normal dark:bg-ink-700">{{ __('Locked') }}</span> @endif
            </h2>
            <p class="mt-1 text-sm text-dust">{{ $topic->author?->name }} - <span dir="ltr">{{ $topic->created_at->format('D j M Y · H:i') }}</span></p>
            <div class="mt-4 whitespace-pre-line leading-loose" dir="auto">{{ $topic->body }}</div>
        </article>

        {{-- Replies --}}
        <section class="space-y-3">
            <h3 class="scm-label text-dust">{{ trans_choice(':count reply|:count replies', $topic->replies_count ?? $replies->count(), ['count' => $topic->replies_count ?? $replies->count()]) }}</h3>
            @foreach ($replies as $reply)
                <div id="reply-{{ $reply->id }}" @if ($loop->last) data-latest @endif class="flex gap-3 rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-ink text-xs font-semibold text-paper dark:bg-paper dark:text-ink">{{ $reply->author?->initials() }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-2 text-sm">
                            <span class="font-medium">{{ $reply->author?->name ?? __('Deleted account') }}</span>
                            @if ($reply->author && $course->isTaughtBy($reply->author)) <span class="rounded-full bg-signal/10 px-2 py-0.5 text-xs text-signal">{{ __('Instructor') }}</span> @endif
                            <span class="text-dust" dir="ltr">{{ $reply->created_at->diffForHumans() }}</span>
                        </p>
                        <div class="mt-2 whitespace-pre-line leading-relaxed" dir="auto">{{ $reply->body }}</div>

                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            @if (! $topic->is_locked || $canTeach)
                                <button type="button" class="text-xs font-medium text-signal underline" data-reply-to="{{ $reply->id }}" data-reply-name="{{ $reply->author?->name ?? __('Deleted account') }}">{{ __('Reply') }}</button>
                            @endif
                            @if ($canTeach || $reply->author_id === $me->id)
                                <form method="POST" action="{{ route('lms.discussions.replies.destroy', [$course, $topic, $reply]) }}" onsubmit="return confirm(@js(__('Remove this reply?')))">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs text-dust underline hover:text-signal">{{ __('Remove') }}</button>
                                </form>
                            @endif
                        </div>

                        {{-- Nested replies --}}
                        @if (($children[$reply->id] ?? collect())->isNotEmpty())
                            <div class="mt-4 space-y-3 border-s-2 border-paper-200 ps-4 dark:border-ink-600">
                                @foreach ($children[$reply->id] as $child)
                                    <div id="reply-{{ $child->id }}" class="flex gap-3">
                                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-paper-200 text-[10px] font-semibold text-ink dark:bg-ink-700 dark:text-paper">{{ $child->author?->initials() }}</span>
                                        <div class="min-w-0 flex-1">
                                            <p class="flex flex-wrap items-center gap-2 text-sm">
                                                <span class="font-medium">{{ $child->author?->name ?? __('Deleted account') }}</span>
                                                @if ($child->author && $course->isTaughtBy($child->author)) <span class="rounded-full bg-signal/10 px-2 py-0.5 text-xs text-signal">{{ __('Instructor') }}</span> @endif
                                                <span class="text-dust" dir="ltr">{{ $child->created_at->diffForHumans() }}</span>
                                            </p>
                                            <div class="mt-1 whitespace-pre-line leading-relaxed text-sm" dir="auto">{{ $child->body }}</div>
                                            @if ($canTeach || $child->author_id === $me->id)
                                                <form method="POST" action="{{ route('lms.discussions.replies.destroy', [$course, $topic, $child]) }}" class="mt-1" onsubmit="return confirm(@js(__('Remove this reply?')))">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="text-xs text-dust underline hover:text-signal">{{ __('Remove') }}</button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </section>

        @if ($topic->is_locked && ! $canTeach)
            <p class="rounded-2xl bg-paper-50 px-5 py-4 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('This topic is locked. No new replies.') }}</p>
        @else
            <form id="reply-form" method="POST" action="{{ route('lms.discussions.reply', [$course, $topic]) }}" class="space-y-3">
                @csrf
                <input type="hidden" name="parent_id" id="reply-parent-id" value="">
                <div id="replying-to" class="hidden items-center gap-2 rounded-xl bg-signal/10 px-4 py-2 text-sm text-signal-600">
                    <span>{{ __('Replying to') }} <strong id="replying-to-name"></strong></span>
                    <button type="button" id="reply-cancel" class="ms-auto underline">{{ __('Cancel') }}</button>
                </div>
                <x-academy.field name="body" id="reply-body" type="textarea" rows="4" :label="__('Your reply')" dir="auto" required maxlength="20000" />
                <button type="submit" class="scm-btn-primary">{{ __('Reply') }}</button>
            </form>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const parent = document.getElementById('reply-parent-id');
        const banner = document.getElementById('replying-to');
        const name = document.getElementById('replying-to-name');
        const body = document.getElementById('reply-body');
        const cancel = document.getElementById('reply-cancel');
        if (!parent || !banner) return;
        document.querySelectorAll('[data-reply-to]').forEach((btn) => {
            btn.addEventListener('click', () => {
                parent.value = btn.dataset.replyTo;
                name.textContent = btn.dataset.replyName || '';
                banner.classList.remove('hidden');
                banner.classList.add('flex');
                body?.focus();
                document.getElementById('reply-form')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        });
        cancel?.addEventListener('click', () => {
            parent.value = '';
            banner.classList.add('hidden');
            banner.classList.remove('flex');
        });
    })();
</script>
@endpush