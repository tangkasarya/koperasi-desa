@php
    $user = auth()->user();
    $roleLabel = match ($user?->role) {
        'admin' => 'Admin / Bendahara',
        'ketua' => 'Ketua Koperasi',
        'anggota' => 'Anggota',
        default => 'Pengguna',
    };

    $initials = collect(explode(' ', trim((string) ($user?->name ?? 'KP'))))
        ->filter()
        ->take(2)
        ->map(fn ($word) => strtoupper(mb_substr($word, 0, 1)))
        ->implode('');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title . ' — ' : '' }}{{ $koperasiName ?? config('app.name', 'KSP Desa') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700|jetbrains-mono:400,500&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#F7F6F2] text-stone-900">
        <div x-data="{ sidebarOpen: false }" class="min-h-screen flex">
            <!-- Mobile Backdrop -->
            <div
                x-show="sidebarOpen"
                x-transition.opacity
                @click="sidebarOpen = false"
                class="fixed inset-0 z-30 bg-stone-950/35 backdrop-blur-[1px] lg:hidden"
                style="display: none;"
            ></div>

            <!-- Sidebar Rail -->
            <aside
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                class="fixed inset-y-0 left-0 z-40 w-60 bg-white border-r border-stone-200 flex flex-col transform transition-transform duration-200 ease-out lg:translate-x-0 lg:static lg:inset-auto"
            >
                <!-- Brand Masthead dengan Logo Resmi Koperasi -->
                <div class="h-16 px-4 flex items-center justify-between border-b border-stone-200 shrink-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                        <x-koperasi-logo class="w-9 h-9" />
                        <div class="min-w-0">
                            <p class="text-xs font-bold tracking-tight text-stone-900 truncate leading-tight">
                                {{ $koperasiName ?? 'KSP Desa' }}
                            </p>
                            <p class="text-[10px] font-medium text-stone-500 truncate mt-0.5">
                                Simpan Pinjam Desa
                            </p>
                        </div>
                    </a>

                    <button
                        type="button"
                        @click="sidebarOpen = false"
                        class="lg:hidden p-1.5 rounded text-stone-500 hover:bg-stone-100"
                        aria-label="Tutup menu"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Role Navigation (Khusus Menu Operasional Koperasi) -->
                <x-sidebar-nav />

                <!-- Footer Identitas Ringkas -->
                <div class="border-t border-stone-200/80 px-4 py-3 text-[11px] text-stone-400 flex items-center justify-between shrink-0">
                    <span>KSP Desa</span>
                    <span class="font-mono tabular-nums">{{ date('Y') }}</span>
                </div>
            </aside>

            <!-- Main Column -->
            <div class="flex-1 flex flex-col min-w-0">
                <!-- Crisp Topbar dengan Menu Profil di Kanan Atas -->
                <header class="sticky top-0 z-20 h-16 bg-white/95 backdrop-blur-sm border-b border-stone-200 flex items-center justify-between px-4 sm:px-6 lg:px-8 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            class="lg:hidden p-1.5 -ml-1.5 rounded text-stone-600 hover:bg-stone-100"
                            aria-label="Buka menu navigasi"
                        >
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>

                        <div class="min-w-0">
                            @if (isset($header))
                                {{ $header }}
                            @else
                                <h1 class="text-sm sm:text-base font-semibold tracking-tight text-stone-900 truncate">
                                    {{ $title ?? 'Dashboard' }}
                                </h1>
                            @endif
                        </div>
                    </div>

                    <!-- Kanan Atas: Tanggal + Dropdown Profil & Keluar -->
                    <div class="flex items-center gap-3 sm:gap-4 shrink-0">
                        <span class="hidden md:inline font-mono text-xs text-stone-500 tabular-nums">
                            {{ now()->format('d/m/Y') }}
                        </span>

                        @if ($user)
                            <span class="hidden md:inline-block h-4 w-px bg-stone-200"></span>

                            <div
                                x-data="{ open: false, userName: {{ \Illuminate\Support\Js::from($user->name) }} }"
                                @profile-updated.window="if ($event.detail && $event.detail.name) userName = $event.detail.name"
                                @keydown.escape.window="open = false"
                                class="relative"
                            >
                                <button
                                    type="button"
                                    @click="open = !open"
                                    class="flex items-center gap-2.5 pl-1.5 pr-2.5 py-1.5 rounded-lg border border-transparent hover:border-stone-200 hover:bg-stone-50 transition-all"
                                >
                                    <span class="w-8 h-8 rounded-md bg-emerald-900 text-amber-100 font-semibold text-xs flex items-center justify-center shrink-0">
                                        {{ $initials }}
                                    </span>
                                    <div class="hidden sm:block text-left leading-tight">
                                        <p class="text-xs font-semibold text-stone-900 max-w-[140px] truncate" x-text="userName"></p>
                                        <p class="text-[11px] text-stone-500">{{ $roleLabel }}</p>
                                    </div>
                                    <svg
                                        class="w-4 h-4 text-stone-400 transition-transform duration-150"
                                        :class="open ? 'rotate-180 text-stone-700' : ''"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke-width="1.75"
                                        stroke="currentColor"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </button>

                                <!-- Dropdown Menu Profil -->
                                <div
                                    x-show="open"
                                    @click.outside="open = false"
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                    style="display: none;"
                                    class="absolute right-0 mt-2 w-60 bg-white border border-stone-200 rounded-lg shadow-xl shadow-stone-900/10 py-1.5 z-40"
                                >
                                    <div class="px-4 py-2.5 border-b border-stone-100">
                                        <p class="text-xs font-semibold text-stone-900 truncate" x-text="userName"></p>
                                        <p class="text-[11px] text-stone-500 truncate mt-0.5">{{ $user->email }}</p>
                                        <span class="mt-1.5 inline-block text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded bg-emerald-50 text-emerald-900 border border-emerald-200/80">
                                            {{ $roleLabel }}
                                        </span>
                                    </div>

                                    <div class="py-1">
                                        <a
                                            href="{{ route('profile') }}"
                                            @click="open = false"
                                            class="flex items-center gap-2.5 px-4 py-2 text-sm {{ request()->routeIs('profile') ? 'bg-stone-100 text-emerald-950 font-semibold' : 'text-stone-700 hover:bg-stone-50 hover:text-stone-950' }} transition-colors"
                                        >
                                            <svg class="w-4 h-4 text-stone-500" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                            </svg>
                                            <span>Profil &amp; Keamanan</span>
                                        </a>
                                    </div>

                                    <div class="pt-1 border-t border-stone-100">
                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="w-full flex items-center gap-2.5 px-4 py-2 text-sm text-rose-700 hover:bg-rose-50 transition-colors"
                                            >
                                                <svg class="w-4 h-4 text-rose-600" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                                </svg>
                                                <span>Keluar</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </header>

                <!-- Global Floating Toast Notifications -->
                <x-toast />

                <!-- Workspace Content -->
                <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
