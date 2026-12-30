<div class="space-y-6">
    @if (! $member)
        <div class="bg-white border border-amber-300 border-l-4 border-l-amber-600 rounded-r-lg p-6">
            <h2 class="text-base font-semibold text-stone-900">Profil Keanggotaan Belum Terhubung</h2>
            <p class="text-sm mt-1 text-stone-600">Hubungi Admin Bendahara untuk menghubungkan akun Anda dengan data anggota.</p>
        </div>
    @else
        @php
            $shu = $estimate['summary'];
            $row = $estimate['member_row'];
            $modalSharePct = $shu['total_all_savings'] > 0 ? round(($row['saving_balance'] / $shu['total_all_savings']) * 100, 2) : 0;
            $usahaSharePct = $shu['total_all_usaha'] > 0 ? round(($row['usaha_contribution'] / $shu['total_all_usaha']) * 100, 2) : 0;
        @endphp

        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-4 border-b border-stone-200">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-stone-900">Estimasi Sisa Hasil Usaha (SHU) Saya</h2>
                <p class="text-sm text-stone-500 mt-0.5">
                    Perhitungan sementara berdasarkan proporsi simpanan (Jasa Modal) dan partisipasi bunga pinjaman (Jasa Usaha).
                </p>
            </div>

            <div>
                <select wire:model.live="year" class="bg-white border-stone-300 text-stone-800 rounded-md text-sm py-2">
                    @foreach ($years as $y)
                        <option value="{{ $y }}">Tahun Buku {{ $y }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="bg-white border border-stone-200 rounded-lg grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-stone-200">
            <div class="p-5 bg-emerald-950/[0.02]">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-900">Total Estimasi SHU ({{ $shu['year'] }})</p>
                <p class="mt-2 text-2xl font-bold text-emerald-950 tabular-nums">
                    Rp {{ number_format($row['total_shu'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs text-stone-500">Jasa Modal + Jasa Usaha</p>
            </div>

            <div class="p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">SHU Jasa Modal ({{ $shu['jasa_modal_persen'] }}%)</p>
                <p class="mt-2 text-xl font-bold text-stone-900 tabular-nums">
                    Rp {{ number_format($row['jasa_modal'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs text-stone-500 tabular-nums">Porsi simpanan Anda: {{ $modalSharePct }}%</p>
            </div>

            <div class="p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">SHU Jasa Usaha ({{ $shu['jasa_usaha_persen'] }}%)</p>
                <p class="mt-2 text-xl font-bold text-stone-900 tabular-nums">
                    Rp {{ number_format($row['jasa_usaha'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs text-stone-500 tabular-nums">Porsi jasa usaha Anda: {{ $usahaSharePct }}%</p>
            </div>
        </div>

        <div class="bg-white border border-stone-200 rounded-lg p-6 max-w-2xl">
            <h3 class="text-sm font-semibold text-stone-900 mb-3">Rincian Dasar Perhitungan Tahun {{ $shu['year'] }}</h3>
            <dl class="divide-y divide-stone-100 text-sm">
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-stone-600">Total Simpanan Aktif Anda (s.d. 31/12/{{ $shu['year'] }})</dt>
                    <dd class="font-semibold text-stone-900 tabular-nums">Rp {{ number_format($row['saving_balance'], 0, ',', '.') }}</dd>
                </div>
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-stone-600">Total Simpanan Seluruh Anggota</dt>
                    <dd class="text-stone-700 tabular-nums">Rp {{ number_format($shu['total_all_savings'], 0, ',', '.') }}</dd>
                </div>
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-stone-600">Kontribusi Bunga &amp; Denda Anda Tahun {{ $shu['year'] }}</dt>
                    <dd class="font-semibold text-stone-900 tabular-nums">Rp {{ number_format($row['usaha_contribution'], 0, ',', '.') }}</dd>
                </div>
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-stone-600">Laba Bersih Koperasi Tahun {{ $shu['year'] }}</dt>
                    <dd class="font-semibold text-emerald-900 tabular-nums">Rp {{ number_format($shu['effective_net_profit'], 0, ',', '.') }}</dd>
                </div>
            </dl>
            <p class="mt-4 text-xs text-stone-500 leading-relaxed">
                Catatan: Angka di atas merupakan estimasi otomatis sistem hingga hari ini. Pembagian SHU final ditetapkan pada Rapat Anggota Tahunan (RAT).
            </p>
        </div>
    @endif
</div>
