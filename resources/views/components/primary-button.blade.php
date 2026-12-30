<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center px-4 py-2.5 bg-emerald-900 border border-transparent rounded-md font-semibold text-sm text-white hover:bg-emerald-800 focus:bg-emerald-800 active:bg-emerald-950 focus:outline-none focus:ring-2 focus:ring-emerald-800/30 focus:ring-offset-1 transition-colors duration-150 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
