@extends('layouts.academy')

@section('title', __('ATHEER'))

@section('content')
    <x-academy.page-header :title="__('ATHEER')" :eyebrow="__('Tools')" :back="route('tools.index')" :back-label="__('Tools')">
        <x-slot:description>{{ __('Your film projects: screenplay, breakdown, shot list, storyboard, schedule, call sheets and budget. Saved on the server; share each one with Editors and Viewers.') }}</x-slot:description>
    </x-academy.page-header>

    <div class="mx-auto max-w-7xl space-y-12 px-4 py-10 sm:px-6 lg:px-8">

        @unless ($hasAccess)
            <div class="rounded-2xl bg-amber-400/10 p-5 text-sm ring-1 ring-amber-400/40">
                {{ __('Your account does not include ATHEER right now. You can still open projects shared with you; your own projects are read-only.') }}
            </div>
        @endunless

        {{-- My projects --}}
        <section>
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="font-display text-2xl font-semibold">{{ __('My projects') }}</h2>
                    @if ($hasAccess && $accessEnds)
                        <p class="mt-1 text-sm text-dust">{{ __('Access until :date', ['date' => $accessEnds->translatedFormat('j F Y')]) }}</p>
                    @endif
                </div>
                @if ($hasAccess)
                    <form method="POST" action="{{ route('atheer.store') }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        <x-academy.field name="title" :label="__('New project')" required maxlength="255" dir="auto" :placeholder="__('Project title')" :live="false" class="w-64" />
                        <button type="submit" class="scm-btn-primary">{{ __('Create') }}</button>
                    </form>
                @endif
            </div>

            <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($mine as $project)
                    @include('atheer.partials.project-card', ['project' => $project, 'badge' => trans_choice('{0} Not shared|{1} Shared with 1 person|[2,*] Shared with :count people', $project->members->count(), ['count' => $project->members->count()])])
                @empty
                    <p class="rounded-2xl bg-paper-50 px-8 py-12 text-center text-dust ring-1 ring-paper-200 sm:col-span-2 xl:col-span-3 dark:bg-ink-800 dark:ring-ink-700">
                        {{ $hasAccess ? __('No projects yet. Give your first one a title above.') : __('No projects yet.') }}
                    </p>
                @endforelse
            </div>
        </section>

        {{-- Shared with me --}}
        <section>
            <h2 class="font-display text-2xl font-semibold">{{ __('Shared with me') }}</h2>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($shared as $project)
                    @php($role = $project->memberRole(auth()->user()))
                    @include('atheer.partials.project-card', ['project' => $project, 'badge' => ($role === 'editor' ? __('Editor') : __('Viewer')).' · '.$project->owner->name])
                @empty
                    <p class="rounded-2xl bg-paper-50 px-8 py-10 text-center text-dust ring-1 ring-paper-200 sm:col-span-2 xl:col-span-3 dark:bg-ink-800 dark:ring-ink-700">{{ __('Nothing shared with you yet.') }}</p>
                @endforelse
            </div>
        </section>

        {{-- Lecturers: their students' projects --}}
        @if ($students->isNotEmpty())
            <section>
                <h2 class="font-display text-2xl font-semibold">{{ __('My students\' projects') }}</h2>
                <p class="mt-1 text-sm text-dust">{{ __('Read-only. You see these because the owners are in your courses.') }}</p>
                <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($students as $project)
                        @include('atheer.partials.project-card', ['project' => $project, 'badge' => __('Read-only').' · '.$project->owner->name])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
