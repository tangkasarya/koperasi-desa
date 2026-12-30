<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $koperasiName ?? 'Koperasi Simpan Pinjam Desa' }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700|jetbrains-mono:400,500&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#F7F6F2] text-stone-900 min-h-screen flex flex-col">
        <!-- Top Masthead -->
        <header class="border-b border-stone-200 bg-white">
            <div class="max-w-5xl mx-auto px-6 h-16 flex items-center justify-between">
                <div class="flex items-center gap-3 min-w-0">
                    <x-koperasi-logo class="w-9 h-9" />
                    <div class="min-w-0">
                        <span class="block font-semibold text-sm sm:text-base tracking-tight text-stone-900 truncate leading-tight">
                            {{ $koperasiName ?? 'Koperasi Simpan Pinjam Desa' }}
                        </span>
                        <span class="block text-[11px] text-stone-500 truncate">
                            Koperasi Simpan Pinjam Desa
                        </span>
                    </div>
                </div>

                <div class="shrink-0">
                    @auth
                        <a
                            href="{{ route('dashboard') }}"
                            class="inline-flex items-center px-4 py-2 rounded-md bg-emerald-900 text-white text-sm font-medium hover:bg-emerald-800 transition-colors"
                        >
                            Buka Dashboard
                        </a>
                    @else
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex items-center px-4 py-2 rounded-md bg-emerald-900 text-white text-sm font-medium hover:bg-emerald-800 transition-colors"
                        >
                            Masuk
                        </a>
                    @endauth
                </div>
            </div>
        </header>

        <!-- Main Editorial Content -->
        <main class="flex-1 max-w-5xl w-full mx-auto px-6 py-14 sm:py-20">
            <div class="grid lg:grid-cols-12 gap-10 lg:gap-12 items-start">
                <div class="lg:col-span-7 space-y-6">
                    <div class="inline-flex items-center gap-3">
                        <x-koperasi-logo class="w-11 h-11" />
                        <div>
                            <p class="font-mono text-xs uppercase tracking-widest text-emerald-900 font-semibold">
                                Sistem Informasi KSP Desa
                            </p>
                            <p class="text-xs text-stone-500">{{ $koperasiName ?? 'Koperasi Simpan Pinjam Desa' }}</p>
                        </div>
                    </div>
                    <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-stone-900 leading-tight">
                        Pencatatan simpanan, pinjaman, dan buku kas yang tertib untuk anggota desa.
                    </h1>
                    <p class="text-base text-stone-600 leading-relaxed max-w-xl">
                        Portal resmi pengelolaan transaksi {{ $koperasiName ?? 'Koperasi Simpan Pinjam Desa' }}. Pengurus mengelola anggota, mutasi kas, serta persetujuan pinjaman; anggota dapat memantau saldo simpanan dan jadwal angsuran kapan saja.
                    </p>

                    <div class="pt-2 flex flex-wrap items-center gap-3">
                        @auth
                            <a
                                href="{{ route('dashboard') }}"
                                class="inline-flex items-center px-5 py-2.5 rounded-md bg-emerald-900 text-white text-sm font-semibold hover:bg-emerald-800 transition-colors"
                            >
                                Lanjut ke Dashboard
                            </a>
                        @else
                            <a
                                href="{{ route('login') }}"
                                class="inline-flex items-center px-5 py-2.5 rounded-md bg-emerald-900 text-white text-sm font-semibold hover:bg-emerald-800 transition-colors"
                            >
                                Masuk ke Akun Koperasi
                            </a>
                        @endauth
                    </div>
                </div>

                <!-- Ringkasan Ketentuan Koperasi (Data Asli dari Tabel settings) -->
                <div class="lg:col-span-5 bg-white border border-stone-200 rounded-lg overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-stone-200 bg-stone-50/70">
                        <p class="text-xs font-semibold uppercase tracking-wider text-stone-600">
                            Ketentuan Berlaku Koperasi
                        </p>
                    </div>
                    <dl class="divide-y divide-stone-200 text-sm">
                        <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                            <dt class="text-stone-600">Simpanan Pokok</dt>
                            <dd class="font-semibold text-stone-900 tabular-nums">
                                Rp {{ number_format($koperasiRates['simpanan_pokok'] ?? 100000, 0, ',', '.') }}
                            </dd>
                        </div>
                        <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                            <dt class="text-stone-600">Simpanan Wajib / Bulan</dt>
                            <dd class="font-semibold text-stone-900 tabular-nums">
                                Rp {{ number_format($koperasiRates['simpanan_wajib'] ?? 25000, 0, ',', '.') }}
                            </dd>
                        </div>
                        <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                            <dt class="text-stone-600">Bunga Pinjaman Flat</dt>
                            <dd class="font-semibold text-stone-900 tabular-nums">
                                {{ number_format($koperasiRates['bunga_pinjaman_persen'] ?? 1.5, 2, ',', '.') }}% / bulan
                            </dd>
                        </div>
                        <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                            <dt class="text-stone-600">Batas Plafon Pinjaman</dt>
                            <dd class="font-semibold text-stone-900 tabular-nums">
                                {{ rtrim(rtrim(number_format($koperasiRates['maks_plafon_kali_simpanan'] ?? 3, 2, ',', '.'), '0'), ',') }}&times; total simpanan
                            </dd>
                        </div>
                    </dl>
                    <div class="px-5 py-3 bg-stone-50/70 border-t border-stone-200 text-xs text-stone-500">
                        Pendaftaran anggota baru dilayani langsung oleh Admin Bendahara di kantor koperasi.
                    </div>
                </div>
            </div>
        </main>

        <footer class="border-t border-stone-200 bg-white">
            <div class="max-w-5xl mx-auto px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-stone-500">
                <span>{{ $koperasiName ?? 'Koperasi Simpan Pinjam Desa' }}</span>
                <span>Akses khusus pengurus dan anggota terdaftar</span>
            </div>
        </footer>
    </body>
</html>
