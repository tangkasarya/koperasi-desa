@php
    $user = auth()->user();
    $member = $user?->member;
    $roleLabel = match ($user?->role) {
        'admin' => 'Admin / Bendahara',
        'ketua' => 'Ketua Koperasi',
        'anggota' => 'Anggota Koperasi',
        default => 'Pengguna',
    };
    $initials = collect(explode(' ', trim((string) ($user?->name ?? 'KP'))))
        ->filter()
        ->take(2)
        ->map(fn ($word) => strtoupper(mb_substr($word, 0, 1)))
        ->implode('');
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1 class="text-sm sm:text-base font-semibold tracking-tight text-stone-900">
            Profile &amp; Keamanan Akun
        </h1>
    </x-slot>

    <div class="space-y-6">
        <div class="pb-4 border-b border-stone-200">
            <h2 class="text-xl font-bold tracking-tight text-stone-900">Profile &amp; Keamanan Akun</h2>
            <p class="text-sm text-stone-500 mt-0.5">
                Kelola nama tampilan, alamat email login, serta perbarui kata sandi akun koperasi Anda secara berkala.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Kolom Kiri (4): Kartu Identitas & Keanggotaan -->
            <div class="lg:col-span-4 space-y-6">
                <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
                    <div class="h-16 bg-emerald-950 px-5 flex items-center justify-end">
                        <x-koperasi-logo variant="light" class="w-8 h-8 opacity-90" />
                    </div>
                    <div class="px-5 pb-5">
                        <div class="relative z-10 -mt-8 mb-3 flex items-end justify-between">
                            <span class="w-16 h-16 rounded-xl bg-emerald-900 border-4 border-white text-amber-100 font-bold text-xl flex items-center justify-center shadow-sm">
                                {{ $initials }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200/80 px-2.5 py-1 rounded-full">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-700"></span>
                                Akun Aktif
                            </span>
                        </div>

                        <h3 class="text-base font-bold text-stone-900">{{ $user?->name }}</h3>
                        <p class="text-xs text-stone-500 mt-0.5">{{ $user?->email }}</p>

                        <dl class="mt-4 pt-4 border-t border-stone-100 space-y-2.5 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-stone-500">Peran Akses</dt>
                                <dd class="font-semibold text-stone-900">{{ $roleLabel }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-stone-500">Terdaftar Sejak</dt>
                                <dd class="font-mono text-stone-700 tabular-nums">{{ $user?->created_at?->format('d/m/Y') ?? '-' }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                @if ($member)
                    <div class="bg-white border border-stone-200 rounded-lg p-5">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-3">
                            Data Keanggotaan Koperasi
                        </p>
                        <dl class="divide-y divide-stone-100 text-xs">
                            <div class="py-2 flex items-center justify-between gap-3">
                                <dt class="text-stone-500">Kode Anggota</dt>
                                <dd class="font-mono font-semibold text-emerald-900">{{ $member->member_code }}</dd>
                            </div>
                            <div class="py-2 flex items-center justify-between gap-3">
                                <dt class="text-stone-500">NIK</dt>
                                <dd class="font-mono text-stone-800 tabular-nums">{{ $member->nik }}</dd>
                            </div>
                            <div class="py-2 flex items-center justify-between gap-3">
                                <dt class="text-stone-500">No. Telepon</dt>
                                <dd class="text-stone-800 tabular-nums">{{ $member->phone ?: '-' }}</dd>
                            </div>
                            <div class="py-2 flex items-center justify-between gap-3">
                                <dt class="text-stone-500">Tanggal Gabung</dt>
                                <dd class="font-mono text-stone-800 tabular-nums">{{ $member->join_date?->format('d/m/Y') ?? '-' }}</dd>
                            </div>
                            <div class="py-2 flex items-start justify-between gap-3">
                                <dt class="text-stone-500 shrink-0">Alamat</dt>
                                <dd class="text-stone-800 text-right">{{ $member->address ?: '-' }}</dd>
                            </div>
                        </dl>
                        <p class="mt-3 pt-3 border-t border-stone-100 text-[11px] text-stone-500 leading-relaxed">
                            Perubahan data NIK, alamat, atau dokumen KTP dilakukan melalui Admin Bendahara koperasi.
                        </p>
                    </div>
                @endif
            </div>

            <!-- Kolom Kanan (8): Form Edit Profil & Ubah Password -->
            <div class="lg:col-span-8 space-y-6">
                <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
                    <livewire:profile.update-profile-information-form />
                </div>

                <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
                    <livewire:profile.update-password-form />
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
