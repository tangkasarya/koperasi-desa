@props([
    'variant' => 'color',
])

@if ($variant === 'light')
    <svg {{ $attributes->merge(['class' => 'w-9 h-9 shrink-0']) }} viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <rect width="48" height="48" rx="10" fill="#064E3B"/>
        <rect x="2.5" y="2.5" width="43" height="43" rx="8" stroke="#FCD34D" stroke-opacity="0.55" stroke-width="1.5"/>
        <path d="M11 21.5L24 12L37 21.5" stroke="#FDE68A" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M15.5 23.5V33.5M24 21.5V33.5M32.5 23.5V33.5" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round"/>
        <path d="M11.5 35.5H36.5" stroke="#FDE68A" stroke-width="2.4" stroke-linecap="round"/>
        <circle cx="24" cy="17.25" r="1.75" fill="#FDE68A"/>
    </svg>
@else
    <svg {{ $attributes->merge(['class' => 'w-9 h-9 shrink-0']) }} viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <rect width="48" height="48" rx="10" fill="#14532D"/>
        <rect x="2.5" y="2.5" width="43" height="43" rx="8" stroke="#D97706" stroke-opacity="0.65" stroke-width="1.5"/>
        <path d="M11 21.5L24 12L37 21.5" stroke="#FDE68A" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M15.5 23.5V33.5M24 21.5V33.5M32.5 23.5V33.5" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round"/>
        <path d="M11.5 35.5H36.5" stroke="#FDE68A" stroke-width="2.4" stroke-linecap="round"/>
        <circle cx="24" cy="17.25" r="1.75" fill="#FDE68A"/>
    </svg>
@endif
