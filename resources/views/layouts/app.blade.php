@php
    $user = auth()->user();
    $roleLabel = match ($user?->role) {
        'admin' => 'Admin / Bendahara',
        'ketua' => 'Ketua Koperasi',
        'anggota' => 'Anggota',
        default => 'Pengguna',
    };
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title . ' — ' : '' }}{{ $koperasiName ?? config('app.name', 'KSP Desa') }}</title>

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
                class="fixed inset-0 z-30 bg-stone-950/35 lg:hidden"
                style="display: none;"
            ></div>

            <!-- Sidebar Rail -->
            <aside
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                class="fixed inset-y-0 left-0 z-40 w-60 bg-white border-r border-stone-200 flex flex-col transform transition-transform duration-200 ease-out lg:translate-x-0 lg:static lg:inset-auto"
            >
                <!-- Brand Masthead -->
                <div class="h-14 px-4 flex items-center justify-between border-b border-stone-200 shrink-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                        <span class="w-7 h-7 rounded bg-emerald-900 text-white flex items-center justify-center font-mono text-[11px] font-semibold tracking-wider shrink-0">
                            KSP
                        </span>
                        <span class="text-sm font-semibold tracking-tight text-stone-900 truncate">
                            {{ $koperasiName ?? 'KSP Desa' }}
                        </span>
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

                <!-- Role Navigation -->
                <x-sidebar-nav />

                <!-- Compact User Footer -->
                @if ($user)
                    <div class="border-t border-stone-200 p-3 bg-stone-50/70 shrink-0">
                        <div class="flex items-center justify-between gap-2">
                            <a href="{{ route('profile') }}" class="min-w-0 flex-1 group">
                                <p class="text-xs font-semibold text-stone-900 truncate group-hover:text-emerald-900 transition-colors">
                                    {{ $user->name }}
                                </p>
                                <p class="text-[11px] text-stone-500 truncate">{{ $user->email }}</p>
                            </a>
                            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                                @csrf
                                <button
                                    type="submit"
                                    title="Keluar"
                                    aria-label="Keluar"
                                    class="p-1.5 rounded text-stone-500 hover:text-rose-700 hover:bg-rose-50 transition-colors"
                                >
                                    @include('components.sidebar-icon', ['icon' => 'logout', 'active' => false])
                                </button>
                            </form>
                        </div>
                    </div>
                @endif
            </aside>

            <!-- Main Column -->
            <div class="flex-1 flex flex-col min-w-0">
                <!-- Crisp Topbar -->
                <header class="sticky top-0 z-20 h-14 bg-white/95 backdrop-blur-sm border-b border-stone-200 flex items-center justify-between px-4 sm:px-6 lg:px-8 shrink-0">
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

                    <div class="flex items-center gap-3 shrink-0 text-xs">
                        <span class="hidden sm:inline font-mono text-stone-500 tabular-nums">
                            {{ now()->format('d/m/Y') }}
                        </span>
                        @if ($user)
                            <span class="h-3.5 w-px bg-stone-200 hidden sm:inline-block"></span>
                            <span class="font-medium text-stone-700">{{ $roleLabel }}</span>
                        @endif
                    </div>
                </header>

                <!-- Global Flash Messages -->
                @if (session('success') || session('error'))
                    <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-5">
                        @if (session('success'))
                            <div class="border border-emerald-200 border-l-4 border-l-emerald-800 bg-emerald-50/70 rounded-r-md px-4 py-3 text-sm text-emerald-950">
                                {{ session('success') }}
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="border border-rose-200 border-l-4 border-l-rose-700 bg-rose-50/70 rounded-r-md px-4 py-3 text-sm text-rose-950">
                                {{ session('error') }}
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Workspace Content -->
                <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
