@extends('layouts.academy')

@section('title', $project->title.' · '.__('ATHEER'))

@section('content')
    @include('atheer.partials.project-bar')

    <div class="mx-auto grid max-w-7xl gap-6 px-4 py-8 sm:px-6 lg:grid-cols-[240px_minmax(0,1fr)] lg:px-8">
        <aside class="rounded-2xl bg-ink p-3 text-paper">
            @include('atheer.partials.section-nav', ['current' => null])
        </aside>

        <section class="space-y-6">
            <div class="rounded-3xl bg-paper-50 p-8 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                <p class="scm-label text-signal">{{ __('ATHEER') }}</p>
                <h2 class="mt-2 font-display text-2xl font-semibold">{{ __('Open a section to start') }}</h2>
                <p class="mt-3 max-w-2xl leading-relaxed text-dust">{{ __('Everything is saved on the server as you work. The Storyboard is still moving over from the desktop app.') }}</p>
                <a href="{{ route('atheer.section', [$project, 'screenplay']) }}" class="scm-btn-primary mt-5 inline-flex">{{ __('Open the Screenplay') }}</a>
            </div>

            @if ($canManage)
                <x-academy.panel :title="__('Project details')">
                    <form method="POST" action="{{ route('atheer.update', $project) }}" class="grid gap-4 sm:grid-cols-2">
                        @csrf @method('PUT')
                        <x-academy.field name="title" :label="__('Title')" :value="$project->title" required maxlength="255" dir="auto" :live="false" />
                        <x-academy.field name="genre" :label="__('Genre')" :value="$project->genre" maxlength="100" dir="auto" :live="false" />
                        <x-academy.field name="logline" type="textarea" rows="2" :label="__('Logline')" :value="$project->logline" dir="auto" :live="false" class="sm:col-span-2" />
                        <div class="sm:col-span-2"><button type="submit" class="scm-btn-primary">{{ __('Save') }}</button></div>
                    </form>
                </x-academy.panel>

                <details class="rounded-2xl bg-paper-50 p-5 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                    <summary class="cursor-pointer text-sm text-dust">{{ __('Delete this project') }}</summary>
                    <form method="POST" action="{{ route('atheer.destroy', $project) }}" class="mt-4 flex flex-wrap items-end gap-3">
                        @csrf @method('DELETE')
                        <x-academy.field name="confirm_title" :label="__('Type the project title to confirm')" required dir="auto" :live="false" class="w-72" />
                        <button type="submit" class="rounded-full bg-signal px-5 py-2.5 text-sm font-medium text-white">{{ __('Delete for good') }}</button>
                    </form>
                    <p class="mt-2 text-xs text-dust">{{ __('Everything in it is deleted for everyone it is shared with. This cannot be undone.') }}</p>
                </details>
            @elseif ($project->owner_id !== auth()->id())
                <p class="text-sm text-dust">{{ __('Owner: :name', ['name' => $project->owner->name]) }}</p>
            @endif
        </section>
    </div>
@endsection
