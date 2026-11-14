@extends('layouts.academy')

@section('title', __('New course'))

@section('content')
    <x-academy.page-header :title="__('New course')" :eyebrow="__('Manage')" :back="route('academy.manage.index')" :back-label="__('Courses')">
        <x-slot:description>{{ __('Start with the essentials. Modules and lessons come next.') }}</x-slot:description>
    </x-academy.page-header>

    <form method="POST" action="{{ route('academy.manage.store') }}" class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        @csrf
        @include('academy.manage.partials.course-form')
    </form>
@endsection
