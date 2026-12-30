<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $koperasiName ?? config('app.name', 'KSP Desa') }} — Masuk</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700|jetbrains-mono:400,500&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#F7F6F2] text-stone-900">
        <div class="min-h-screen grid lg:grid-cols-12">
            <!-- Panel Identitas Koperasi -->
            <div class="hidden lg:flex lg:col-span-5 xl:col-span-5 bg-emerald-950 text-stone-100 p-12 flex-col justify-between">
                <div>
                    <a href="/" class="inline-flex items-center gap-3">
                        <span class="w-9 h-9 rounded border border-emerald-700 bg-emerald-900 flex items-center justify-center font-mono text-xs font-semibold tracking-wider text-emerald-100">
                            KSP
                        </span>
                        <span class="text-sm font-semibold tracking-tight text-white">
                            {{ $koperasiName ?? 'Koperasi Simpan Pinjam Desa' }}
                        </span>
                    </a>
                </div>

                <div class="max-w-sm space-y-5">
                    <p class="font-mono text-xs uppercase tracking-widest text-emerald-300/90">
                        Sistem Pencatatan Keuangan
                    </p>
                    <h1 class="text-3xl font-semibold tracking-tight text-white leading-snug">
                        Administrasi simpanan, pinjaman, dan buku kas desa dalam satu buku besar.
                    </h1>
                    <p class="text-sm text-emerald-100/75 leading-relaxed">
                        Akses dibedakan untuk Admin Bendahara, Ketua Koperasi, dan Anggota. Pembuatan akun anggota baru dilakukan melalui pengurus koperasi.
                    </p>
                </div>

                <div class="pt-6 border-t border-emerald-900 text-xs text-emerald-200/70 flex items-center justify-between">
                    <span>{{ $koperasiName ?? 'KSP Desa' }}</span>
                    <span class="font-mono">{{ date('Y') }}</span>
                </div>
            </div>

            <!-- Panel Form -->
            <div class="lg:col-span-7 flex flex-col justify-center px-6 py-12 sm:px-12">
                <div class="w-full max-w-md mx-auto">
                    <div class="lg:hidden mb-8">
                        <a href="/" class="inline-flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded bg-emerald-900 text-white flex items-center justify-center font-mono text-xs font-semibold">
                                KSP
                            </span>
                            <span class="text-sm font-semibold text-stone-900">
                                {{ $koperasiName ?? 'KSP Desa' }}
                            </span>
                        </a>
                    </div>

                    <div class="bg-white border border-stone-200 rounded-lg p-7 sm:p-8">
                        {{ $slot }}
                    </div>

                    <p class="mt-6 text-center text-xs text-stone-500">
                        Belum memiliki akun? Hubungi pengurus koperasi untuk pendaftaran anggota.
                    </p>
                </div>
            </div>
        </div>
    </body>
</html>
