@extends('layouts.academy')

@section('title', __('Accounts'))

@section('content')
    <x-academy.page-header :title="__('Accounts')" :eyebrow="__('Administration')">
        <x-slot:description>{{ __('Create accounts for school students, staff, short-course students and tool buyers. Each new person gets an email to set their own password.') }}</x-slot:description>
        <x-slot:actions>
            <a href="{{ route('admin.users.create') }}" class="scm-btn-primary">{{ __('New account') }}</a>
        </x-slot:actions>
    </x-academy.page-header>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        @include('admin.partials.flash')

        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-end gap-4">
            <x-academy.field name="q" :label="__('Search')" :value="$search" :live="false" class="min-w-64 flex-1" :placeholder="__('Name, email or student number')" />
            <x-academy.field name="type" type="select" :label="__('Account type')" :value="$type?->value" :live="false"
                :options="['' => __('All types')] + \App\Enums\AccountType::options()" class="w-64" />
            <button type="submit" class="scm-btn-ghost">{{ __('Filter') }}</button>
        </form>

        @if ($users->isEmpty())
            <div class="mt-8 rounded-3xl bg-paper-50 px-8 py-14 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                {{ __('No accounts match.') }}
            </div>
        @else
            <ul class="mt-8 divide-y divide-paper-200 overflow-hidden rounded-3xl bg-paper-50 ring-1 ring-paper-200 dark:divide-ink-700 dark:bg-ink-800 dark:ring-ink-700">
                @foreach ($users as $user)
                    <li>
                        <a href="{{ route('admin.users.edit', $user) }}" class="flex flex-wrap items-center gap-4 px-5 py-4 transition hover:bg-paper-100 sm:px-6 dark:hover:bg-ink-700">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-ink text-xs font-semibold text-paper dark:bg-paper dark:text-ink">{{ $user->initials() }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="font-medium"><x-lms.student-name :student="$user" /></p>
                                <p class="truncate text-sm text-dust" dir="ltr">{{ $user->email }}</p>
                            </div>
                            <span class="text-sm">{{ $user->account_type->label() }}@if ($user->isStaff() && $user->role) · {{ app()->getLocale() === 'ar' ? $user->role->name_ar : $user->role->name_en }}@endif</span>
                            @unless ($user->is_active)
                                <span class="rounded-full bg-signal/10 px-3 py-1 text-xs font-medium text-signal-600">{{ __('Deactivated') }}</span>
                            @endunless
                            @if ($user->email_verified_at === null)
                                <span class="rounded-full bg-paper-200 px-3 py-1 text-xs text-dust dark:bg-ink-700">{{ __('Password not set yet') }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>

            @if ($users->hasPages())
                <div class="mt-6">{{ $users->links() }}</div>
            @endif
        @endif
    </div>
@endsection
