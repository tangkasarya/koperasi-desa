<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center px-4 py-2.5 bg-white border border-stone-300 rounded-md font-medium text-sm text-stone-700 hover:bg-stone-50 hover:border-stone-400 focus:outline-none focus:ring-2 focus:ring-emerald-800/20 focus:ring-offset-1 transition-colors duration-150 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
