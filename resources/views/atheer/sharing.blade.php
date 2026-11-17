@extends('layouts.academy')

@section('title', __('Sharing').' · '.$project->title)

@php($roles = ['editor' => __('Editor — can change everything'), 'viewer' => __('Viewer — read-only')])

@section('content')
    @include('atheer.partials.project-bar', ['canEdit' => \Illuminate\Support\Facades\Gate::allows('update', $project)])

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[minmax(0,1fr)_360px] lg:px-8">
        <section class="space-y-4">

            <h2 class="font-display text-2xl font-semibold">{{ __('People with access') }}</h2>
            <ul class="divide-y divide-paper-200 overflow-hidden rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:divide-ink-700 dark:bg-ink-800 dark:ring-ink-700">
                <li class="flex flex-wrap items-center gap-4 px-5 py-4">
                    <span class="min-w-0 flex-1"><span class="block font-medium">{{ $project->owner->name }}</span><span class="text-sm text-dust" dir="ltr">{{ $project->owner->email }}</span></span>
                    <span class="rounded-full bg-signal/10 px-3 py-1 text-xs font-medium text-signal">{{ __('Owner') }}</span>
                </li>
                @foreach ($project->members as $member)
                    <li class="flex flex-wrap items-center gap-4 px-5 py-4">
                        <span class="min-w-0 flex-1"><span class="block font-medium">{{ $member->user->name }}</span><span class="text-sm text-dust" dir="ltr">{{ $member->user->email }}</span></span>
                        @if ($canManage)
                            <form method="POST" action="{{ route('atheer.member.update', [$project, $member]) }}">
                                @csrf @method('PUT')
                                <select name="role" onchange="this.form.submit()" class="rounded-full border-0 bg-white py-1.5 ps-3 pe-8 text-sm ring-1 ring-paper-300 dark:bg-ink-900 dark:ring-ink-600" aria-label="{{ __('Role of :name', ['name' => $member->user->name]) }}">
                                    <option value="editor" @selected($member->role === 'editor')>{{ __('Editor') }}</option>
                                    <option value="viewer" @selected($member->role === 'viewer')>{{ __('Viewer') }}</option>
                                </select>
                                <noscript><button type="submit" class="underline">{{ __('Save') }}</button></noscript>
                            </form>
                        @else
                            <span class="rounded-full bg-paper-200 px-3 py-1 text-xs dark:bg-ink-700">{{ $member->role === 'editor' ? __('Editor') : __('Viewer') }}</span>
                        @endif
                        @if ($canManage || $member->user_id === auth()->id())
                            <form method="POST" action="{{ route('atheer.member.remove', [$project, $member]) }}"
                                onsubmit="return confirm(@js($member->user_id === auth()->id() ? __('Leave this project?') : __('Remove :name from this project?', ['name' => $member->user->name])))">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-sm text-dust underline hover:text-signal">{{ $member->user_id === auth()->id() ? __('Leave') : __('Remove') }}</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if ($project->members->isEmpty())
                <p class="text-sm text-dust">{{ __('Only the owner can open this project so far.') }}</p>
            @endif
        </section>

        <aside>
            @if ($canManage)
                <x-academy.panel :title="__('Share by email')" :description="__('Only people who have ATHEER access, in your own group (college, short courses or buyers), can be added. They get an email with a link.')">
                    <form method="POST" action="{{ route('atheer.invite', $project) }}" class="space-y-4">
                        @csrf
                        <x-academy.field name="email" type="email" :label="__('Email')" required maxlength="255" dir="ltr" :live="false" />
                        <x-academy.field name="role" type="select" :label="__('Role')" :value="old('role', 'viewer')" required :live="false" :options="$roles" />
                        <button type="submit" class="scm-btn-primary w-full">{{ __('Share') }}</button>
                    </form>
                </x-academy.panel>
            @else
                <p class="rounded-2xl bg-paper-50 p-5 text-sm text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('Only the owner can add or remove people.') }}</p>
            @endif
        </aside>
    </div>
@endsection
