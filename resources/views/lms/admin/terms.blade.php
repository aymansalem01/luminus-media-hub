@extends('layouts.lms')

@section('title', __('Semesters and intakes'))

@php($statusClass = ['current' => 'bg-signal text-white', 'upcoming' => 'bg-signal/10 text-signal', 'past' => 'bg-paper-200 text-dust dark:bg-ink-700'])

@section('content')
    <x-lms.header :title="__('Semesters and intakes')" :eyebrow="__('School LMS')">
        <x-slot:description>{{ __('Semesters set the dates: their courses show as current, upcoming or past by themselves. An intake is a program\'s group of students who start together.') }}</x-slot:description>
        <x-slot:actions><a href="{{ route('lms.admin.open') }}" class="scm-btn-primary">{{ __('Open a semester') }}</a></x-slot:actions>
    </x-lms.header>

    <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8">
        @include('admin.partials.flash')
        @if ($errors->any())
            <div role="alert" class="rounded-2xl bg-signal/10 p-4 text-sm text-signal-600">
                @foreach ($errors->all() as $error) <p>{{ $error }}</p> @endforeach
            </div>
        @endif

        {{-- Semesters --}}
        <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_340px]">
            <section>
                <h2 class="font-display text-xl font-semibold">{{ __('Semesters') }}</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($semesters as $semester)
                        <details class="rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                            <summary class="flex cursor-pointer list-none flex-wrap items-center gap-x-4 gap-y-1 p-4">
                                <span class="scm-label text-signal" dir="ltr">{{ $semester->code }}</span>
                                <span class="min-w-0 flex-1 font-medium">{{ $semester->typeLabel() }} <span dir="ltr">{{ $semester->academic_year }}</span></span>
                                <span class="text-sm text-dust" dir="ltr">{{ $semester->starts_on->format('d M Y') }} – {{ $semester->ends_on->format('d M Y') }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $statusClass[$semester->status()] }}">{{ __(ucfirst($semester->status())) }}</span>
                                <a href="{{ route('lms.admin.index', ['semester' => $semester->id]) }}" class="text-sm underline decoration-signal underline-offset-4">{{ __(':c courses', ['c' => $semester->courses_count]) }}</a>
                            </summary>
                            <div class="border-t border-paper-200 p-4 dark:border-ink-700">
                                <form method="POST" action="{{ route('lms.admin.terms.semesters.update', $semester) }}" class="grid gap-4 sm:grid-cols-4">
                                    @csrf @method('PUT')
                                    @include('lms.admin.semester-fields', ['semester' => $semester])
                                    <div class="sm:col-span-4 flex flex-wrap items-center gap-4">
                                        <button type="submit" class="scm-btn-primary">{{ __('Save') }}</button>
                                    </div>
                                </form>
                                <form method="POST" action="{{ route('lms.admin.terms.semesters.destroy', $semester) }}" class="mt-3" onsubmit="return confirm(@js(__('Delete this semester?')))">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-sm text-dust underline hover:text-signal">{{ __('Delete semester') }}</button>
                                </form>
                            </div>
                        </details>
                    @empty
                        <p class="rounded-2xl bg-paper-50 px-8 py-10 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('No semesters yet.') }}</p>
                    @endforelse
                </div>
            </section>

            <aside>
                <x-academy.panel :title="__('New semester')" :description="__('Only the type and start date are needed. The code, academic year and end date (16 weeks, or 2 months for summer) are filled in for you.')">
                    <form method="POST" action="{{ route('lms.admin.terms.semesters.store') }}" class="grid gap-4">
                        @csrf
                        @include('lms.admin.semester-fields', ['semester' => null])
                        <button type="submit" class="scm-btn-primary w-full">{{ __('Add semester') }}</button>
                    </form>
                </x-academy.panel>
            </aside>
        </div>

        {{-- Intakes --}}
        <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_340px]">
            <section>
                <h2 class="font-display text-xl font-semibold">{{ __('Intakes') }}</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($intakes as $intake)
                        <details class="rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                            <summary class="flex cursor-pointer list-none flex-wrap items-center gap-x-4 gap-y-1 p-4">
                                <span class="scm-label text-signal" dir="ltr">{{ $intake->code }}</span>
                                <span class="min-w-0 flex-1 font-medium">{{ $intake->program?->label() }}</span>
                                <span class="text-sm text-dust">{{ $intake->starts_on->translatedFormat('F Y') }}</span>
                                <span class="text-sm text-dust">{{ __(':s students', ['s' => $intake->students_count]) }} ·
                                    <a href="{{ route('lms.admin.index', ['intake' => $intake->id]) }}" class="underline decoration-signal underline-offset-4">{{ __(':c courses', ['c' => $intake->courses_count]) }}</a></span>
                            </summary>
                            <div class="border-t border-paper-200 p-4 dark:border-ink-700">
                                <form method="POST" action="{{ route('lms.admin.terms.intakes.update', $intake) }}" class="grid gap-4 sm:grid-cols-3">
                                    @csrf @method('PUT')
                                    @include('lms.admin.intake-fields', ['intake' => $intake])
                                    <div class="sm:col-span-3"><button type="submit" class="scm-btn-primary">{{ __('Save') }}</button></div>
                                </form>
                                <form method="POST" action="{{ route('lms.admin.terms.intakes.destroy', $intake) }}" class="mt-3" onsubmit="return confirm(@js(__('Delete this intake?')))">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-sm text-dust underline hover:text-signal">{{ __('Delete intake') }}</button>
                                </form>
                            </div>
                        </details>
                    @empty
                        <p class="rounded-2xl bg-paper-50 px-8 py-10 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">{{ __('No intakes yet.') }}</p>
                    @endforelse
                </div>
            </section>

            <aside>
                <x-academy.panel :title="__('New intake')" :description="__('Choose the program and the month it starts. The code is made from the program\'s intake prefix, like F1026 or BA1026-F.')">
                    <form method="POST" action="{{ route('lms.admin.terms.intakes.store') }}" class="grid gap-4">
                        @csrf
                        @include('lms.admin.intake-fields', ['intake' => null])
                        <button type="submit" class="scm-btn-primary w-full">{{ __('Add intake') }}</button>
                    </form>
                </x-academy.panel>
            </aside>
        </div>
    </div>
@endsection
