@extends('layouts.academy')

@section('title', __('Tools'))

@section('content')
    <x-academy.page-header :title="__('Tools')" :eyebrow="__('Creative Media Hub')">
        <x-slot:description>{{ __('Professional tools for film students and creators. Our students and staff use them free; anyone can buy access.') }}</x-slot:description>
    </x-academy.page-header>

    <div class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-6 md:grid-cols-2 lg:px-8">
        @foreach ($tools as $tool)
            @php($user = auth()->user())
            {{-- null means access with no end date; false means no access. --}}
            @php($ends = $user ? $user->toolAccessEndsAt($tool) : false)
            <article class="flex flex-col rounded-[28px] bg-paper-50 p-8 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700 sm:p-10">
                <h2 class="font-display text-3xl font-bold">{{ $tool->name() }}</h2>
                <p class="mt-3 flex-1 leading-relaxed text-dust">{{ $tool->description() }}</p>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    @if ($ends !== false)
                        @if ($tool->code === \App\Models\Tool::ATHEER)
                            <a href="{{ route('atheer.index') }}" class="scm-btn-primary">{{ __('Open') }}</a>
                        @else
                            <a href="{{ $tool->launchUrl() }}" target="_blank" rel="noopener" class="scm-btn-primary">{{ __('Open') }}</a>
                        @endif
                        <span class="text-sm text-dust">
                            @if ($ends === null)
                                {{ __('You have access.') }}
                            @else
                                {{ __('Access until :date', ['date' => $ends->translatedFormat('j F Y')]) }}
                            @endif
                        </span>
                    @elseif ($user)
                        <span class="text-sm text-dust">{{ __('Your account does not include this tool. Contact us to buy access.') }}</span>
                    @else
                        <a href="{{ route('login') }}" class="scm-btn-primary">{{ __('Sign in') }}</a>
                        <span class="text-sm text-dust">{{ __('Available to buy: 1 month, 3 months or 1 year.') }}</span>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
@endsection
