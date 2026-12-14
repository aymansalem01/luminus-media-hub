@extends('layouts.academy')

@section('title', __('New account'))

@section('content')
    <x-academy.page-header :title="__('New account')" :eyebrow="__('Administration')" :back="route('admin.users.index')" :back-label="__('Accounts')">
        <x-slot:description>{{ __('The account type is fixed once the account is created.') }}</x-slot:description>
    </x-academy.page-header>

    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6 lg:px-8">
        <x-academy.panel>
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-5">
                @csrf
                <x-academy.field name="student_number" :label="__('Student number')" dir="ltr" maxlength="32" :hint="__('For student accounts.')" />
                <x-academy.field name="name" :label="__('Full name')" required maxlength="255" />
                <x-academy.field name="email" type="email" :label="__('Email')" dir="ltr" required maxlength="255" />
                <x-academy.field name="account_type" type="select" :label="__('Account type')" required
                    :options="['' => __('Choose a type')] + \App\Enums\AccountType::options()" />
                <x-academy.field name="staff_role" type="select" :label="__('Staff role')"
                    :hint="__('Only for staff accounts.')"
                    :options="['' => '—', 'instructor' => __('Instructor'), 'admin' => __('Administrator')]" />
                <x-academy.field name="password" type="password" :label="__('Password (optional)')" dir="ltr" autocomplete="new-password"
                    :hint="__('Set a password now if email is not configured. Leave empty to send a set-password email instead.')" />
                <x-academy.field name="password_confirmation" type="password" :label="__('Confirm password')" dir="ltr" autocomplete="new-password" />
                <button type="submit" class="scm-btn-primary w-full">{{ __('Create account') }}</button>
            </form>
        </x-academy.panel>
    </div>
@endsection
