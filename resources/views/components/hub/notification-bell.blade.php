{{-- The bell, with how many notices are unread. --}}
@auth
    @php($unread = auth()->user()->unreadNotifications()->count())
    <a href="{{ route('notifications.index') }}" {{ $attributes->class('relative flex size-9 items-center justify-center rounded-full text-dust-light transition hover:bg-white/10 hover:text-paper') }}
       aria-label="{{ $unread ? trans_choice('{1} 1 unread notification|[2,*] :count unread notifications', $unread, ['count' => $unread]) : __('Notifications') }}">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" aria-hidden="true"><path d="M6 9a6 6 0 1112 0c0 6 2 7 2 7H4s2-1 2-7M10 20a2 2 0 004 0"/></svg>
        @if ($unread)
            <span class="absolute -end-0.5 -top-0.5 flex min-w-4 items-center justify-center rounded-full bg-signal px-1 text-[10px] font-semibold leading-4 text-white" dir="ltr">{{ $unread > 9 ? '9+' : $unread }}</span>
        @endif
    </a>
@endauth
