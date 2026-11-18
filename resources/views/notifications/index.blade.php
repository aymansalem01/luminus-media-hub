@extends($layout)

@section('title', __('Notifications'))

@php
    $icons = [
        'grade' => 'M12 3l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.4l-5.2 2.7 1-5.8L3.5 9.2l5.9-.9z',
        'assignment' => 'M9 4h6l1 2h3v15H5V6h3zM9 12l2 2 4-4',
        'announcement' => 'M3 11v2l13 5V6zM16 8a4 4 0 010 8M6 13v5h3',
        'reply' => 'M21 12a8 8 0 01-11.6 7.1L4 20l1-4.6A8 8 0 1121 12z',
        'atheer' => 'M4 8h16v12H4zM4 8l3-4h4L8 8m4 0l3-4h4l-3 4',
    ];
@endphp

@section('content')
    @if ($layout === 'layouts.lms')
        <x-lms.header :title="__('Notifications')" :eyebrow="__('School LMS')" />
    @else
        <x-academy.page-header :title="__('Notifications')" />
    @endif

    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        @include('admin.partials.flash')

        @if ($notices->isNotEmpty())
            <form method="POST" action="{{ route('notifications.read-all') }}" class="mb-4 flex justify-end">
                @csrf
                <button type="submit" class="text-sm underline decoration-signal underline-offset-4">{{ __('Mark all as read') }}</button>
            </form>
        @endif

        <ul class="divide-y divide-paper-200 overflow-hidden rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:divide-ink-700 dark:bg-ink-800 dark:ring-ink-700">
            @forelse ($notices as $notice)
                @php($unread = $notice->read_at === null)
                <li>
                    <a href="{{ route('notifications.open', $notice->id) }}" @class(['flex items-start gap-4 px-5 py-4 transition hover:bg-paper-100 dark:hover:bg-ink-700', 'bg-signal/5' => $unread])>
                        <span @class(['mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-full', 'bg-signal text-white' => $unread, 'bg-paper-200 text-dust dark:bg-ink-700' => ! $unread])>
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icons[$notice->data['kind'] ?? ''] ?? $icons['announcement'] }}"/></svg>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span @class(['block', 'font-medium' => $unread]) dir="auto">{{ __($notice->data['text'] ?? '', $notice->data['params'] ?? []) }}</span>
                            <span class="text-xs text-dust">{{ $notice->created_at->diffForHumans() }}</span>
                        </span>
                        @if ($unread) <span class="mt-2 size-2 shrink-0 rounded-full bg-signal" aria-label="{{ __('Unread') }}"></span> @endif
                    </a>
                </li>
            @empty
                <li class="px-6 py-12 text-center text-dust">{{ __('No notifications yet.') }}</li>
            @endforelse
        </ul>

        <div class="mt-6">{{ $notices->links() }}</div>
    </div>
@endsection
