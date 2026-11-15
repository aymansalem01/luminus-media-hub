@extends('layouts.academy')

@section('title', __('Register for :course', ['course' => $course->translated('title')]))

@section('content')
    <x-academy.page-header :title="$course->translated('title')" :eyebrow="__('Register for this course')" :back="route('academy.course', $course)" :back-label="__('Course page')">
        <x-slot:description>{{ __('Create your account to request a place. The team reviews every request before the course opens for you.') }}</x-slot:description>
    </x-academy.page-header>

    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6 lg:px-8">
        <x-academy.panel>
            <form method="POST" action="{{ route('academy.join.store', $course) }}" class="space-y-5">
                @csrf
                <x-academy.field name="name" :label="__('Full name')" required maxlength="255" autocomplete="name" />
                <x-academy.field name="email" type="email" :label="__('Email')" dir="ltr" required maxlength="255" autocomplete="email" />
                <x-academy.field name="password" type="password" :label="__('Password')" dir="ltr" required autocomplete="new-password" />
                <x-academy.field name="password_confirmation" type="password" :label="__('Confirm password')" dir="ltr" required autocomplete="new-password" />
                <button type="submit" class="scm-btn-primary w-full !py-3">{{ __('Create account and request a place') }}</button>
            </form>
            <p class="mt-5 text-center text-sm text-dust">
                {{ __('Already have one?') }}
                <a href="{{ route('login') }}" class="font-medium underline decoration-signal underline-offset-4">{{ __('Sign in') }}</a>
            </p>
        </x-academy.panel>
    </div>
@endsection
