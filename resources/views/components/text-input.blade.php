@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'bg-white border-stone-300 text-stone-900 placeholder-stone-400 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm shadow-none']) }}>
