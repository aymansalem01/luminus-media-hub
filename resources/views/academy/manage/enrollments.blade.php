@extends('layouts.academy')

@section('title', __('Student access'))

@section('content')
    <x-academy.page-header :title="__('Student access')" :eyebrow="__('Manage')" :back="route('academy.manage.index')" :back-label="__('Courses')">
        <x-slot:description>{{ __('Open a course on a student\'s account, or take access away. No payment is taken here.') }}</x-slot:description>
    </x-academy.page-header>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-[360px_minmax(0,1fr)] lg:px-8">
        <aside>
            <x-academy.panel :title="__('Grant access')" :description="__('The student needs an account with a confirmed email address first.')" class="lg:sticky lg:top-24">
                <form method="POST" action="{{ route('academy.manage.enrollments.store') }}" class="space-y-5">
                    @csrf
                    <x-academy.field name="course_id" type="select" :label="__('Course')" required
                        :options="['' => __('Choose a course')] + $courses->mapWithKeys(fn ($course) => [$course->id => $course->translated('title').($course->isPublished() ? '' : ' — '.__('Draft'))])->all()" />
                    <x-academy.field name="email" type="email" :label="__('Student email')" dir="ltr" required maxlength="255" placeholder="student@example.com" />
                    <button type="submit" class="scm-btn-primary w-full">{{ __('Grant access') }}</button>
                </form>
            </x-academy.panel>
        </aside>

        <section aria-labelledby="enrollments-heading">
            @if ($pending->isNotEmpty())
                <div class="mb-10">
                    <h2 class="font-display text-lg font-semibold">{{ __('Waiting for approval') }} <span class="scm-label text-signal" dir="ltr">{{ $pending->count() }}</span></h2>
                    <ul class="mt-5 divide-y divide-paper-200 overflow-hidden rounded-3xl bg-paper-50 ring-1 ring-signal/40 dark:divide-ink-700 dark:bg-ink-800">
                        @foreach ($pending as $request)
                            <li class="flex flex-wrap items-center gap-4 px-5 py-4 sm:px-6">
                                <div class="min-w-0 flex-1">
                                    <p class="font-medium">{{ $request->user?->name }}</p>
                                    <p class="truncate text-sm text-dust" dir="ltr">{{ $request->user?->email }}</p>
                                    @if ($request->user && ! $request->user->hasVerifiedEmail())
                                        <p class="text-xs text-signal-600">{{ __('Email not confirmed yet') }}</p>
                                    @endif
                                </div>
                                <p class="min-w-0 truncate text-sm sm:w-56" dir="{{ $request->course?->translatedDirection('title') }}">{{ $request->course?->translated('title') }}</p>
                                <form method="POST" action="{{ route('academy.manage.enrollments.approve', $request) }}">
                                    @csrf
                                    <button type="submit" class="scm-btn-primary !px-4 !py-1.5 text-xs">{{ __('Approve') }}</button>
                                </form>
                                <form method="POST" action="{{ route('academy.manage.enrollments.destroy', $request) }}" onsubmit="return confirm(@js(__('Decline this request?')))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="scm-btn-ghost !px-4 !py-1.5 text-xs hover:!border-signal hover:text-signal-600">{{ __('Decline') }}</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex items-baseline justify-between gap-4">
                <h2 id="enrollments-heading" class="font-display text-lg font-semibold">{{ __('Recent access') }}</h2>
                <span class="scm-label text-dust" dir="ltr">{{ $enrollments->total() }}</span>
            </div>

            @if ($enrollments->isEmpty())
                <div class="mt-5 rounded-3xl bg-paper-50 px-8 py-14 text-center text-dust ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    {{ __('No students have been given access yet.') }}
                </div>
            @else
                <ul class="mt-5 divide-y divide-paper-200 overflow-hidden rounded-3xl bg-paper-50 ring-1 ring-paper-200 dark:divide-ink-700 dark:bg-ink-800 dark:ring-ink-700">
                    @foreach ($enrollments as $enrollment)
                        <li class="flex flex-wrap items-center gap-4 px-5 py-4 sm:px-6">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-ink text-xs font-semibold text-paper dark:bg-paper dark:text-ink">
                                {{ $enrollment->user?->initials() }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="font-medium">{{ $enrollment->user?->name }}</p>
                                <p class="truncate text-sm text-dust" dir="ltr">{{ $enrollment->user?->email }}</p>
                            </div>
                            <div class="min-w-0 sm:w-56">
                                <p class="truncate text-sm" dir="{{ $enrollment->course?->translatedDirection('title') }}">{{ $enrollment->course?->translated('title') }}</p>
                                <p class="text-xs text-dust" dir="ltr">{{ $enrollment->created_at?->format('Y-m-d') }}</p>
                            </div>
                            <form method="POST" action="{{ route('academy.manage.enrollments.destroy', $enrollment) }}" onsubmit="return confirm(@js(__('Remove this student\'s access to the course?')))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="scm-btn-ghost !px-4 !py-1.5 text-xs hover:!border-signal hover:text-signal-600">{{ __('Revoke') }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>

                @if ($enrollments->hasPages())
                    <div class="mt-6">{{ $enrollments->links() }}</div>
                @endif
            @endif
        </section>
    </div>
@endsection
