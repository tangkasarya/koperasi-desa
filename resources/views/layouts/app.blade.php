@php
    $user = auth()->user();
    $roleBadge = match ($user?->role) {
        'admin' => ['label' => 'Admin / Bendahara', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
        'ketua' => ['label' => 'Ketua Koperasi', 'class' => 'bg-amber-100 text-amber-800 border-amber-200'],
        'anggota' => ['label' => 'Anggota', 'class' => 'bg-sky-100 text-sky-800 border-sky-200'],
        default => ['label' => 'Pengguna', 'class' => 'bg-slate-100 text-slate-700 border-slate-200'],
    };
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title . ' - ' : '' }}{{ $koperasiName ?? config('app.name', 'KSP Desa') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-800">
        <div x-data="{ sidebarOpen: false }" class="min-h-screen flex">
            <!-- Mobile Backdrop -->
            <div
                x-show="sidebarOpen"
                x-transition.opacity
                @click="sidebarOpen = false"
                class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden"
                style="display: none;"
            ></div>

            <!-- Sidebar Desktop & Mobile Drawer -->
            <aside
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200 flex flex-col transform transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static lg:inset-auto"
            >
                <!-- Brand Header -->
                <div class="h-16 px-4 flex items-center justify-between border-b border-slate-200 shrink-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-lg bg-emerald-600 text-white flex items-center justify-center font-bold text-sm shadow-sm shrink-0">
                            KSP
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-900 truncate leading-tight">
                                {{ $koperasiName ?? 'KSP Desa' }}
                            </p>
                            <p class="text-[11px] text-slate-500 truncate">Sistem Simpan Pinjam</p>
                        </div>
                    </a>

                    <button
                        type="button"
                        @click="sidebarOpen = false"
                        class="lg:hidden p-1.5 rounded-md text-slate-500 hover:bg-slate-100"
                        aria-label="Tutup menu"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- User Info Card -->
                @if ($user)
                    <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
                        <p class="text-sm font-semibold text-slate-800 truncate">{{ $user->name }}</p>
                        <p class="text-xs text-slate-500 truncate">{{ $user->email }}</p>
                        <span class="mt-2 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $roleBadge['class'] }}">
                            {{ $roleBadge['label'] }}
                        </span>
                    </div>
                @endif

                <!-- Role Navigation -->
                <x-sidebar-nav />
            </aside>

            <!-- Main Content Column -->
            <div class="flex-1 flex flex-col min-w-0">
                <!-- Top Bar -->
                <header class="sticky top-0 z-20 h-16 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 lg:px-8 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            class="lg:hidden p-2 -ml-2 rounded-lg text-slate-600 hover:bg-slate-100"
                            aria-label="Buka menu navigasi"
                        >
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>

                        <div class="min-w-0">
                            @if (isset($header))
                                {{ $header }}
                            @else
                                <h1 class="text-lg font-semibold text-slate-800 truncate">
                                    {{ $title ?? 'Dashboard' }}
                                </h1>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <span class="hidden sm:inline-block text-xs text-slate-500">
                            {{ now()->translatedFormat('d M Y') }}
                        </span>
                        @if ($user)
                            <span class="hidden md:inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium border {{ $roleBadge['class'] }}">
                                {{ $roleBadge['label'] }}
                            </span>
                        @endif
                    </div>
                </header>

                <!-- Global Flash Messages -->
                @if (session('success') || session('error'))
                    <div class="px-4 sm:px-6 lg:px-8 pt-4">
                        @if (session('success'))
                            <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between">
                                <span>{{ session('success') }}</span>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800 flex items-center justify-between">
                                <span>{{ session('error') }}</span>
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Page Content -->
                <main class="flex-1 p-4 sm:p-6 lg:p-8">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
