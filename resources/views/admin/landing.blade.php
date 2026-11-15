@extends('layouts.academy')

@section('title', __('Home page content'))

@php
    $sectionNames = [
        'hero' => __('Top of the page'), 'stats' => __('Numbers'), 'programs' => __('Programs'),
        'faculty' => __('Faculty'), 'work' => __('Student work'), 'quote' => __('Alumni quote'),
        'faq' => __('Questions'), 'cta' => __('Closing banner'),
    ];
    $control = 'block w-full rounded-xl border-0 bg-white px-3 py-2 text-sm text-ink ring-1 ring-paper-300 focus:outline-none focus:ring-2 focus:ring-signal dark:bg-ink-900 dark:text-paper dark:ring-ink-600';
@endphp

@section('content')
    <x-academy.page-header :title="__('Home page content')" :eyebrow="__('Administration')">
        <x-slot:description>{{ __('Edit every text on the home page in English and Arabic, and upload images. An empty box keeps the sample text.') }}</x-slot:description>
        <x-slot:actions>
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="scm-btn-ghost">{{ __('View home page') }}</a>
        </x-slot:actions>
    </x-academy.page-header>

    <form method="POST" action="{{ route('admin.landing.update') }}" enctype="multipart/form-data" class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        @csrf
        @method('PUT')
        @include('admin.partials.flash')

        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-2xl bg-signal/10 px-5 py-4 text-sm text-signal-600">{{ $errors->first() }}</div>
        @endif

        <div class="space-y-8">
            @foreach ($sections as $section => $fields)
                <x-academy.panel :title="$sectionNames[$section] ?? $section">
                    <div class="mb-3 hidden grid-cols-[160px_1fr_1fr] gap-4 text-xs text-dust md:grid">
                        <span></span><span>English</span><span>العربية</span>
                    </div>
                    <div class="space-y-3">
                        @foreach ($fields as $field)
                            @php
                                $name = str_replace('.', '__', $field);
                                $label = \Illuminate\Support\Str::after($field, '.');
                                $long = mb_strlen($defaults['en'][$field]) > 70;
                            @endphp
                            <div class="grid items-start gap-2 md:grid-cols-[160px_1fr_1fr] md:gap-4">
                                <span class="scm-label pt-2 text-dust" dir="ltr">{{ $label }}</span>
                                @foreach (['en' => 'ltr', 'ar' => 'rtl'] as $locale => $direction)
                                    @php($value = old("text.$locale.$name", $saved[$locale][$field] ?? ''))
                                    @if ($long)
                                        <textarea name="text[{{ $locale }}][{{ $name }}]" rows="3" dir="{{ $direction }}" maxlength="2000" class="{{ $control }}" placeholder="{{ $defaults[$locale][$field] }}" aria-label="{{ $label }} ({{ $locale }})">{{ $value }}</textarea>
                                    @else
                                        <input type="text" name="text[{{ $locale }}][{{ $name }}]" value="{{ $value }}" dir="{{ $direction }}" maxlength="2000" class="{{ $control }}" placeholder="{{ $defaults[$locale][$field] }}" aria-label="{{ $label }} ({{ $locale }})">
                                    @endif
                                @endforeach
                            </div>
                        @endforeach
                    </div>

                    @php($slots = array_filter($imageSlots, fn ($slot) => \Illuminate\Support\Str::before($slot, '.') === $section || $slot === $section))
                    @if ($slots)
                        <div class="mt-6 grid gap-4 border-t border-paper-200 pt-6 sm:grid-cols-2 lg:grid-cols-4 dark:border-ink-700">
                            @foreach ($slots as $slot)
                                <label class="block text-sm">
                                    <span class="scm-label text-dust" dir="ltr">{{ __('Image') }} · {{ $slot }}</span>
                                    @if ($url = $images[$slot] ?? null)
                                        <img src="{{ $url }}" alt="" class="mt-2 h-24 w-full rounded-xl object-cover">
                                    @endif
                                    <input type="file" name="images[{{ str_replace('.', '__', $slot) }}]" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-xs">
                                </label>
                            @endforeach
                        </div>
                    @endif
                </x-academy.panel>
            @endforeach
        </div>

        <div class="sticky bottom-4 mt-8 flex justify-end">
            <button type="submit" class="scm-btn-primary !px-8 !py-3 shadow-xl">{{ __('Save home page') }}</button>
        </div>
    </form>
@endsection
