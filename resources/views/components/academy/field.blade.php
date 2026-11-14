@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'options' => null,
    'rows' => 4,
    'hint' => null,
    'dir' => null,
    'live' => true,
])

@php
    $id = $attributes->get('id', 'field-'.str_replace(['[', ']'], '-', $name));
    // "live" is false for forms on the page that were not the one just submitted,
    // so their fields ignore the other form's old input and errors.
    // "links[0][url]" -> "links.0.url" for old input and error lookups.
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $hasError = $live && $errors->has($key);
    $current = $live ? old($key, $value) : $value;
    $control = 'block w-full rounded-xl border-0 bg-white px-4 py-3 text-ink ring-1 ring-paper-300 transition placeholder:text-dust-light focus:outline-none focus:ring-2 focus:ring-signal dark:bg-ink-900 dark:text-paper dark:ring-ink-600';
    $control .= $hasError ? ' !ring-signal' : '';
@endphp

<div {{ $attributes->only('class')->class('grid gap-2') }}>
    <label for="{{ $id }}" class="text-sm font-medium">
        {{ $label }}
        @if ($attributes->has('required'))
            <span class="text-signal" aria-hidden="true">*</span>
        @endif
    </label>

    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @if ($dir) dir="{{ $dir }}" @endif
            {{ $attributes->except(['class', 'id'])->merge(['class' => $control.' leading-relaxed']) }}
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>{{ $current }}</textarea>
    @elseif ($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}"
            {{ $attributes->except(['class', 'id'])->merge(['class' => $control]) }}
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @elseif ($type === 'file')
        <input id="{{ $id }}" name="{{ $name }}" type="file"
            {{ $attributes->except(['class', 'id'])->merge(['class' => 'block w-full rounded-xl border border-dashed border-paper-300 bg-white px-4 py-3 text-sm text-dust file:me-4 file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-2 file:text-sm file:font-medium file:text-paper hover:border-dust dark:border-ink-600 dark:bg-ink-900 dark:file:bg-paper dark:file:text-ink']) }}
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $current }}" @if ($dir) dir="{{ $dir }}" @endif
            {{ $attributes->except(['class', 'id'])->merge(['class' => $control]) }}
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
    @endif

    @if ($hasError)
        <p id="{{ $id }}-error" class="text-sm text-signal-600 dark:text-signal">{{ $errors->first($key) }}</p>
    @elseif ($hint)
        <p class="text-xs text-dust">{{ $hint }}</p>
    @endif
</div>
