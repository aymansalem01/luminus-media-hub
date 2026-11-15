@extends('layouts.lms')

@php
    $headings = [
        'page' => [__('Write a page'), __('Text that students read in the page. You can use simple formatting.')],
        'upload' => [__('Upload a file'), __('PDFs, videos, images and audio open right in the page. Other files are offered as a download.')],
        'link' => [__('Add a link'), __('YouTube and Vimeo links play inside the page. Other links open in a new tab.')],
        'drawing' => [__('Draw'), __('Sketch a diagram or a shot plan. It is saved as an image.')],
    ][$kind];
    $action = $topic ? route('lms.topics.update', [$course, $topic]) : route('lms.topics.store', [$course, $lesson]);
@endphp

@section('title', $topic ? __('Edit topic') : $headings[0])

@section('content')
    <x-lms.content-shell :course="$course" :can-teach="$canTeach" :active-lesson="$activeLesson" :active-topic="$activeTopic">
        <a href="{{ route('lms.lesson', [$course, $lesson]) }}" class="scm-label text-dust hover:text-signal">{{ $lesson->translated('title') }}</a>
        <h2 class="mt-1 font-display text-2xl font-bold">{{ $topic ? __('Edit topic') : $headings[0] }}</h2>
        <p class="mt-1 text-sm text-dust">{{ $headings[1] }}</p>

        @if ($errors->any())
            <div role="alert" class="mt-4 rounded-2xl bg-signal/10 px-5 py-3 text-sm text-signal-600">{{ $errors->first() }}</div>
        @endif

        <form id="topic-form" method="POST" action="{{ $action }}" enctype="multipart/form-data" class="mt-6 space-y-5">
            @csrf
            @if ($topic) @method('PUT') @endif
            <input type="hidden" name="kind" value="{{ $kind }}">

            <div class="grid gap-5 sm:grid-cols-2">
                <x-academy.field name="title_ar" :label="__('Title in Arabic')" :value="$topic?->title_ar" dir="rtl" maxlength="255" />
                <x-academy.field name="title_en" :label="__('Title in English')" :value="$topic?->title_en" dir="ltr" maxlength="255" :hint="__('One title is enough. The other language uses it too.')" />
            </div>

            @if ($kind === 'upload')
                <x-academy.field name="file" type="file" :label="__('File')" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.zip,.jpg,.jpeg,.png,.webp,.gif,.mp3,.wav,.m4a,.mp4,.mov,.webm"
                    :hint="$topic?->file_name ? __('Current file: :name. Choose a new one to replace it.', ['name' => $topic->file_name]) : __('PDF, video, image, audio or document. Up to 200 MB.')" />
            @elseif ($kind === 'link')
                <x-academy.field name="url" type="url" :label="__('Link')" :value="$topic?->video_url" dir="ltr" required maxlength="500" placeholder="https://" />
            @elseif ($kind === 'drawing')
                <div>
                    <div class="mb-3 flex flex-wrap items-center gap-2" role="toolbar" aria-label="{{ __('Drawing tools') }}">
                        @foreach (['#0c0c0e', '#ff4b2b', '#1d6fe0', '#1a9b55', '#f5b301', '#ffffff'] as $index => $color)
                            <button type="button" data-color="{{ $color }}" class="size-8 rounded-full ring-2 ring-paper-300 dark:ring-ink-600" style="background: {{ $color }}" aria-label="{{ __('Colour') }} {{ $index + 1 }}"></button>
                        @endforeach
                        <label class="ms-2 flex items-center gap-2 text-sm">{{ __('Size') }}
                            <input type="range" id="draw-size" min="1" max="40" value="4" class="w-28 accent-signal">
                        </label>
                        <button type="button" id="draw-eraser" class="scm-btn-ghost !px-4 !py-1.5 text-xs">{{ __('Eraser') }}</button>
                        <button type="button" id="draw-undo" class="scm-btn-ghost !px-4 !py-1.5 text-xs">{{ __('Undo') }}</button>
                        <button type="button" id="draw-clear" class="scm-btn-ghost !px-4 !py-1.5 text-xs">{{ __('Clear') }}</button>
                    </div>
                    <canvas id="draw-canvas" width="1280" height="720" class="w-full touch-none rounded-2xl bg-white ring-1 ring-paper-300 dark:ring-ink-600" style="cursor: crosshair"
                        @if ($topic?->file_path) data-image="{{ route('lms.topic.file', [$course, $topic]) }}?v={{ $topic->updated_at?->timestamp }}" @endif>{{ __('Drawing area') }}</canvas>
                    <input type="hidden" name="drawing" id="draw-data">
                </div>
            @endif

            @if ($kind === 'page')
                <x-academy.field name="body_ar" type="textarea" rows="12" :label="__('Text in Arabic')" :value="$topic?->body_ar" dir="rtl" />
                <x-academy.field name="body_en" type="textarea" rows="12" :label="__('Text in English')" :value="$topic?->body_en" dir="ltr" />
                <p class="text-xs text-dust" dir="ltr"># Heading &nbsp; **bold** &nbsp; *italic* &nbsp; - list item &nbsp; [link text](https://…)</p>
            @elseif ($kind !== 'drawing')
                <x-academy.field name="body_ar" type="textarea" rows="3" :label="__('Note in Arabic (optional)')" :value="$topic?->body_ar" dir="rtl" />
                <x-academy.field name="body_en" type="textarea" rows="3" :label="__('Note in English (optional)')" :value="$topic?->body_en" dir="ltr" />
            @endif

            <button type="submit" class="scm-btn-primary !px-8 !py-3">{{ __('Save') }}</button>
        </form>
    </x-lms.content-shell>
@endsection

@if ($kind === 'drawing')
    @push('scripts')
        <script>
            // A simple drawing board: pen, colours, size, eraser, undo, clear.
            // On save the picture goes to the server as a PNG, where it is checked again.
            (function () {
                const canvas = document.getElementById('draw-canvas');
                const context = canvas.getContext('2d');
                const output = document.getElementById('draw-data');
                const size = document.getElementById('draw-size');
                let color = '#0c0c0e', erasing = false, drawing = false, changed = false, last = null;
                const history = [];

                const fillWhite = () => { context.fillStyle = '#ffffff'; context.fillRect(0, 0, canvas.width, canvas.height); };
                const snapshot = () => { history.push(context.getImageData(0, 0, canvas.width, canvas.height)); if (history.length > 25) history.shift(); };
                const point = (event) => {
                    const box = canvas.getBoundingClientRect();
                    return { x: (event.clientX - box.left) * canvas.width / box.width, y: (event.clientY - box.top) * canvas.height / box.height };
                };

                fillWhite();
                if (canvas.dataset.image) {
                    const image = new Image();
                    image.onload = () => context.drawImage(image, 0, 0, canvas.width, canvas.height);
                    image.src = canvas.dataset.image;
                }

                canvas.addEventListener('pointerdown', (event) => {
                    snapshot();
                    drawing = true; changed = true; last = point(event);
                    canvas.setPointerCapture(event.pointerId);
                    context.beginPath(); context.fillStyle = erasing ? '#ffffff' : color;
                    context.arc(last.x, last.y, Number(size.value) * (erasing ? 2 : 1) / 2, 0, Math.PI * 2); context.fill();
                });
                canvas.addEventListener('pointermove', (event) => {
                    if (!drawing) return;
                    const next = point(event);
                    context.strokeStyle = erasing ? '#ffffff' : color;
                    context.lineWidth = Number(size.value) * (erasing ? 2 : 1);
                    context.lineCap = 'round'; context.lineJoin = 'round';
                    context.beginPath(); context.moveTo(last.x, last.y); context.lineTo(next.x, next.y); context.stroke();
                    last = next;
                });
                ['pointerup', 'pointercancel', 'pointerleave'].forEach((name) => canvas.addEventListener(name, () => { drawing = false; }));

                document.querySelectorAll('[data-color]').forEach((button) => button.addEventListener('click', () => {
                    color = button.dataset.color; erasing = false;
                    document.getElementById('draw-eraser').classList.remove('!border-signal', 'text-signal');
                }));
                document.getElementById('draw-eraser').addEventListener('click', (event) => {
                    erasing = !erasing;
                    event.currentTarget.classList.toggle('!border-signal', erasing);
                    event.currentTarget.classList.toggle('text-signal', erasing);
                });
                document.getElementById('draw-undo').addEventListener('click', () => { const previous = history.pop(); if (previous) { context.putImageData(previous, 0, 0); changed = true; } });
                document.getElementById('draw-clear').addEventListener('click', () => { snapshot(); fillWhite(); changed = true; });

                document.getElementById('topic-form').addEventListener('submit', () => {
                    // Editing without touching the canvas keeps the saved drawing.
                    if (changed || !canvas.dataset.image) output.value = canvas.toDataURL('image/png');
                });
            })();
        </script>
    @endpush
@endif
