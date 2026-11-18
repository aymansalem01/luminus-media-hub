@extends('layouts.lms')

@section('title', $isOwner ? __('My Portfolio') : __(':name — Portfolio', ['name' => $student->name]))

@php($visibility = ['private' => __('Private — only you'), 'shared' => __('Shared — the college can see it')])

@section('content')
    <x-lms.header :title="$isOwner ? __('My Portfolio') : $student->name" :eyebrow="__('Portfolio')">
        <x-slot:description>
            @if ($student->student_number) <span dir="ltr">{{ $student->student_number }}</span> · @endif
            {{ $program?->label() ?? __('No program') }}@if ($intake) · <span dir="ltr">{{ $intake->code }}</span>@endif
        </x-slot:description>
    </x-lms.header>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-8 sm:px-6 lg:px-8 @if ($isOwner) lg:grid-cols-[minmax(0,1fr)_340px] @endif">
        <section class="min-w-0">
            @include('admin.partials.flash')
            <h2 class="font-display text-lg font-semibold">
                {{ $isOwner ? __('Your work') : __('Shared work') }}
                <span class="text-sm font-normal text-dust">({{ $items->count() }})</span>
            </h2>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                @forelse ($items as $item)
                    @php($fileUrl = $item->file_path ? route('lms.portfolio.file', $item) : null)
                    <article class="flex flex-col overflow-hidden rounded-2xl bg-paper-50 ring-1 ring-paper-200 dark:bg-ink-800 dark:ring-ink-700">
                        <div class="bg-ink">
                            @if ($item->kind === 'image')
                                <img src="{{ $fileUrl }}" alt="{{ $item->title }}" class="aspect-video w-full object-cover" loading="lazy">
                            @elseif ($item->kind === 'video')
                                <video controls preload="metadata" class="aspect-video w-full bg-black" src="{{ $fileUrl }}"></video>
                            @elseif ($item->kind === 'audio')
                                <div class="flex aspect-video items-center px-4"><audio controls preload="none" class="w-full" src="{{ $fileUrl }}"></audio></div>
                            @else
                                <div class="flex aspect-video flex-col items-center justify-center gap-3 text-paper/80">
                                    <svg class="size-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                        @if ($item->kind === 'link') <path d="M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1"/> @else <path d="M7 3h7l4 4v14H7zM14 3v4h4"/> @endif
                                    </svg>
                                    @if ($item->kind === 'link')
                                        <a href="{{ $item->link_url }}" target="_blank" rel="noopener noreferrer nofollow" class="rounded-full bg-paper px-4 py-1.5 text-sm text-ink" dir="ltr">{{ $item->linkHost() }} ↗</a>
                                    @else
                                        <a href="{{ $fileUrl }}" target="_blank" rel="noopener" class="rounded-full bg-paper px-4 py-1.5 text-sm text-ink">{{ __('Open file') }}</a>
                                    @endif
                                </div>
                            @endif
                        </div>
                        <div class="flex flex-1 flex-col gap-1 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-display font-semibold" dir="auto">{{ $item->title }}</h3>
                                @if ($isOwner)
                                    <span @class(['shrink-0 rounded-full px-2 py-0.5 text-xs', 'bg-signal/10 text-signal' => $item->isShared(), 'bg-paper-200 text-dust dark:bg-ink-700' => ! $item->isShared()])>{{ $item->isShared() ? __('Shared') : __('Private') }}</span>
                                @endif
                            </div>
                            @if ($item->description) <p class="text-sm leading-relaxed text-dust" dir="auto">{{ $item->description }}</p> @endif
                            <p class="mt-auto pt-2 text-xs text-dust">{{ $item->created_at->translatedFormat('j F Y') }}</p>

                            @if ($isOwner)
                                <details class="mt-2 text-sm">
                                    <summary class="cursor-pointer text-dust underline">{{ __('Edit') }}</summary>
                                    <form method="POST" action="{{ route('lms.portfolio.update', $item) }}" class="mt-3 space-y-3">
                                        @csrf @method('PUT')
                                        <x-academy.field name="title" :id="'title-'.$item->id" :label="__('Title')" :value="$item->title" required maxlength="255" dir="auto" :live="false" />
                                        <x-academy.field name="description" :id="'desc-'.$item->id" type="textarea" rows="2" :label="__('Description')" :value="$item->description" dir="auto" :live="false" />
                                        <x-academy.field name="visibility" :id="'vis-'.$item->id" type="select" :label="__('Who can see it')" :value="$item->visibility" :live="false" :options="$visibility" />
                                        <button type="submit" class="scm-btn-primary">{{ __('Save') }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('lms.portfolio.destroy', $item) }}" class="mt-2" onsubmit="return confirm(@js(__('Remove this from your portfolio?')))">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-sm text-dust underline hover:text-signal">{{ __('Remove') }}</button>
                                    </form>
                                </details>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="rounded-2xl bg-paper-50 px-8 py-12 text-center text-dust ring-1 ring-paper-200 sm:col-span-2 dark:bg-ink-800 dark:ring-ink-700">
                        {{ $isOwner ? __('Nothing here yet. Add your first piece of work.') : __('No shared work yet.') }}
                    </p>
                @endforelse
            </div>
        </section>

        @if ($isOwner)
            <aside>
                <x-academy.panel :title="__('Add work')" :description="__('Upload an image, video, sound or PDF (up to 50 MB), or add a link to YouTube, Vimeo or Google Drive for bigger videos.')">
                    <form method="POST" action="{{ route('lms.portfolio.store') }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <x-academy.field name="title" :label="__('Title')" required maxlength="255" dir="auto" :live="false" />
                        <x-academy.field name="description" type="textarea" rows="2" :label="__('Description')" dir="auto" :live="false" />
                        <x-academy.field name="file" type="file" :label="__('File')" :live="false" accept=".jpg,.jpeg,.png,.webp,.gif,.mp3,.wav,.m4a,.mp4,.mov,.webm,.pdf" />
                        <x-academy.field name="link_url" type="url" :label="__('Or a link')" placeholder="https://" dir="ltr" maxlength="500" :live="false" />
                        <x-academy.field name="visibility" type="select" :label="__('Who can see it')" :value="old('visibility', 'shared')" :live="false" :options="$visibility" />
                        <button type="submit" class="scm-btn-primary w-full">{{ __('Add to portfolio') }}</button>
                    </form>
                    <p class="mt-3 text-xs text-dust">{{ __(':used of :max MB of files used', ['used' => number_format($usedBytes / 1048576, 1), 'max' => \App\Http\Controllers\Lms\PortfolioController::MAX_TOTAL_BYTES / 1048576]) }}</p>
                </x-academy.panel>
            </aside>
        @endif
    </div>
@endsection
