@props([
    'sidebar' => false,
])

@if($sidebar)
    <flux:sidebar.brand :name="__('Luminus Creative Media Hub')" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center rounded-lg bg-ink text-paper dark:bg-paper dark:text-ink">
            <x-app-logo-icon class="size-5" />
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand :name="__('Luminus Creative Media Hub')" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center rounded-lg bg-ink text-paper dark:bg-paper dark:text-ink">
            <x-app-logo-icon class="size-5" />
        </x-slot>
    </flux:brand>
@endif
