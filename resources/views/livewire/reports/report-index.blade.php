<div class="space-y-6">
    <!-- Header & Tombol Export -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-4 border-b border-stone-200">
        <div>
            <h2 class="text-xl font-bold tracking-tight text-stone-900">Laporan &amp; Perhitungan SHU</h2>
            <p class="text-sm text-stone-500 mt-0.5">
                Rekap resmi ber-kop koperasi siap cetak PDF maupun unduh Excel (.xls) beserta simulasi pembagian SHU tahunan.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a
                href="{{ route('reports.excel', $this->exportParams) }}"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-md bg-white border border-stone-300 text-stone-700 text-sm font-semibold hover:bg-stone-50 active:scale-95 transition-all"
            >
                <svg class="w-4 h-4 text-emerald-800" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                <span>Export Excel</span>
            </a>

            <a
                href="{{ route('reports.print', $this->exportParams) }}"
                target="_blank"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-md bg-emerald-900 text-white text-sm font-semibold hover:bg-emerald-800 active:scale-95 transition-all"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                </svg>
                <span>Cetak / PDF Ber-Kop</span>
            </a>
        </div>
    </div>

    <!-- Navigasi Tab Garis Bawah -->
    <div class="border-b border-stone-200 overflow-x-auto">
        <div class="flex items-center gap-6 min-w-max">
            @php
                $tabs = [
                    'members' => 'Rekap Anggota',
                    'savings' => 'Rekap Simpanan',
                    'loans' => 'Rekap Pinjaman',
                    'cash_flows' => 'Rekap Buku Kas',
                    'shu' => 'Perhitungan & Simulasi SHU',
                ];
            @endphp
            @foreach ($tabs as $key => $label)
                <button
                    type="button"
                    wire:click="setTab('{{ $key }}')"
                    class="pb-3 text-sm border-b-2 transition-colors whitespace-nowrap {{ $activeTab === $key ? 'border-emerald-900 text-emerald-950 font-semibold' : 'border-transparent text-stone-500 hover:text-stone-900 font-medium' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    <!-- Filter Periode Kontekstual -->
    @if ($activeTab !== 'members')
        <div class="bg-white border border-stone-200 rounded-lg px-5 py-3.5 flex flex-wrap items-end gap-4">
            <div>
                <x-input-label for="rep_year" value="Tahun Buku" />
                <select wire:model.live="year" id="rep_year" class="mt-1 bg-white border-stone-300 text-stone-800 rounded-md text-sm py-1.5">
                    @foreach ($years as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
            </div>

            @if (in_array($activeTab, ['savings', 'cash_flows'], true))
                <div>
                    <x-input-label for="rep_month" value="Bulan (Opsional)" />
                    <select wire:model.live="month" id="rep_month" class="mt-1 bg-white border-stone-300 text-stone-800 rounded-md text-sm py-1.5">
                        <option value="">Setahun Penuh</option>
                        @foreach (range(1, 12) as $m)
                            <option value="{{ $m }}">{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($activeTab === 'loans')
                <div>
                    <x-input-label for="rep_loan_status" value="Filter Status Pinjaman" />
                    <select wire:model.live="loanStatus" id="rep_loan_status" class="mt-1 bg-white border-stone-300 text-stone-800 rounded-md text-sm py-1.5">
                        <option value="">Semua Status</option>
                        <option value="pending">Menunggu</option>
                        <option value="active">Aktif</option>
                        <option value="paid_off">Lunas</option>
                        <option value="rejected">Ditolak</option>
                    </select>
                </div>
            @endif

            @if ($activeTab === 'shu')
                <div class="flex-1 min-w-[220px] max-w-xs">
                    <x-input-label for="rep_shu_sim" value="Simulasi SHU Bersih Manual (Rp, Opsional)" />
                    <x-text-input
                        wire:model.live.debounce.300ms="simulatedNetProfit"
                        id="rep_shu_sim"
                        type="number"
                        step="10000"
                        min="0"
                        placeholder="Kosongkan untuk pakai laba riil"
                        class="mt-1 block w-full font-mono text-sm py-1.5 tabular-nums"
                    />
                </div>
            @endif
        </div>
    @endif

    <!-- Konten Laporan per Tab -->
    @if ($activeTab === 'members')
        <div class="bg-white border border-stone-200 rounded-lg grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-stone-200">
            <div class="p-4 sm:p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Anggota</p>
                <p class="mt-1.5 text-xl font-bold text-stone-950 tabular-nums">{{ $reportData['count'] }}</p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Simpanan Pokok</p>
                <p class="mt-1.5 text-xl font-bold text-stone-900 tabular-nums">Rp {{ number_format($reportData['totals']['pokok'], 0, ',', '.') }}</p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Simpanan Wajib</p>
                <p class="mt-1.5 text-xl font-bold text-stone-900 tabular-nums">Rp {{ number_format($reportData['totals']['wajib'], 0, ',', '.') }}</p>
            </div>
            <div class="p-4 sm:p-5 bg-emerald-950/[0.02]">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-900">Total Simpanan</p>
                <p class="mt-1.5 text-xl font-bold text-emerald-950 tabular-nums">Rp {{ number_format($reportData['totals']['total'], 0, ',', '.') }}</p>
            </div>
        </div>
    @elseif ($activeTab === 'savings' || $activeTab === 'cash_flows')
        <div class="bg-white border border-stone-200 rounded-lg grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-stone-200">
            <div class="p-4 sm:p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Masuk ({{ $reportData['period_label'] }})</p>
                <p class="mt-1.5 text-xl font-bold text-emerald-800 tabular-nums">+ Rp {{ number_format($reportData['total_in'], 0, ',', '.') }}</p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Keluar ({{ $reportData['period_label'] }})</p>
                <p class="mt-1.5 text-xl font-bold text-rose-700 tabular-nums">- Rp {{ number_format($reportData['total_out'], 0, ',', '.') }}</p>
            </div>
            <div class="p-4 sm:p-5 bg-emerald-950/[0.02]">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-900">Selisih Bersih</p>
                <p class="mt-1.5 text-xl font-bold text-stone-950 tabular-nums">Rp {{ number_format($reportData['net'], 0, ',', '.') }}</p>
            </div>
        </div>
    @elseif ($activeTab === 'loans')
        <div class="bg-white border border-stone-200 rounded-lg grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-stone-200">
            <div class="p-4 sm:p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Pokok Pinjaman</p>
                <p class="mt-1.5 text-xl font-bold text-stone-950 tabular-nums">Rp {{ number_format($reportData['totals']['amount'], 0, ',', '.') }}</p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Terbayar</p>
                <p class="mt-1.5 text-xl font-bold text-emerald-800 tabular-nums">Rp {{ number_format($reportData['totals']['total_paid'], 0, ',', '.') }}</p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Sisa Pokok Piutang</p>
                <p class="mt-1.5 text-xl font-bold text-amber-800 tabular-nums">Rp {{ number_format($reportData['totals']['remaining_principal'], 0, ',', '.') }}</p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Denda Terkumpul</p>
                <p class="mt-1.5 text-xl font-bold text-rose-700 tabular-nums">Rp {{ number_format($reportData['totals']['total_penalty'], 0, ',', '.') }}</p>
            </div>
        </div>
    @elseif ($activeTab === 'shu')
        <div class="bg-white border border-stone-200 rounded-lg grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-stone-200">
            <div class="p-4 sm:p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Pendapatan - Beban ({{ $reportData['year'] }})</p>
                <p class="mt-1.5 text-xl font-bold text-stone-950 tabular-nums">Rp {{ number_format($reportData['calculated_net_profit'], 0, ',', '.') }}</p>
                <p class="text-[11px] text-stone-500 mt-1 tabular-nums">
                    Bunga+Denda: Rp {{ number_format($reportData['interest_income'] + $reportData['penalty_income'], 0, ',', '.') }}
                </p>
            </div>
            <div class="p-4 sm:p-5 bg-emerald-950/[0.02]">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-900">
                    SHU Dasar {{ $reportData['is_simulated'] ? '(Simulasi)' : '(Riil)' }}
                </p>
                <p class="mt-1.5 text-xl font-bold text-emerald-950 tabular-nums">Rp {{ number_format($reportData['effective_net_profit'], 0, ',', '.') }}</p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Pool Jasa Modal ({{ $reportData['jasa_modal_persen'] }}%)</p>
                <p class="mt-1.5 text-xl font-bold text-stone-900 tabular-nums">Rp {{ number_format($reportData['pool_jasa_modal'], 0, ',', '.') }}</p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Pool Jasa Usaha ({{ $reportData['jasa_usaha_persen'] }}%)</p>
                <p class="mt-1.5 text-xl font-bold text-stone-900 tabular-nums">Rp {{ number_format($reportData['pool_jasa_usaha'], 0, ',', '.') }}</p>
            </div>
        </div>
    @endif

    <!-- Tabel Data Laporan -->
    <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
            @include('reports.table-body', ['type' => $activeTab, 'data' => $reportData, 'forExport' => false])
        </div>
    </div>
</div>
