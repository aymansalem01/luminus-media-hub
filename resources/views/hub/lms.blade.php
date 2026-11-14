@extends('layouts.academy')

@section('title', __('School LMS'))

@section('content')
    <x-academy.page-header :title="__('School LMS')" :eyebrow="__('For school students and staff')">
        <x-slot:description>{{ __('The school LMS is being moved into the hub. Your courses, assignments and grades will appear here.') }}</x-slot:description>
    </x-academy.page-header>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        @guest
            <a href="{{ route('login') }}" class="scm-btn-primary">{{ __('Sign in') }}</a>
        @endguest
    </div>
@endsection
