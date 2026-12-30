@props([
    'name',
    'maxWidth' => '2xl',
])

@php
    $maxWidthClass = match ($maxWidth) {
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
        '3xl' => 'max-w-3xl',
        default => 'max-w-2xl',
    };
@endphp

<div
    x-data="{ show: $wire.entangle('{{ $name }}') }"
    x-show="show"
    x-cloak
    x-effect="document.body.classList.toggle('overflow-hidden', !!show)"
    @keydown.escape.window="if (show) { show = false; $wire.closeModals(); }"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
    style="display: none;"
>
    <!-- Backdrop -->
    <div
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="show = false; $wire.closeModals();"
        class="fixed inset-0 bg-stone-950/45 backdrop-blur-[2px]"
    ></div>

    <!-- Panel Modal (max-h-[90vh] agar header & footer tidak pernah terpotong) -->
    <div
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-3 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-2 sm:translate-y-0 sm:scale-95"
        class="relative z-10 w-full {{ $maxWidthClass }} max-h-[90vh] bg-white border border-stone-200 rounded-xl shadow-2xl shadow-stone-950/15 flex flex-col overflow-hidden"
    >
        {{ $slot }}
    </div>
</div>
