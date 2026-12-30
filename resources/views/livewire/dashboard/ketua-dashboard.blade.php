<div class="space-y-6">
    <!-- Header Pengawasan -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-4 border-b border-stone-200">
        <div>
            <h2 class="text-xl font-bold tracking-tight text-stone-900">Pengawasan Ketua Koperasi</h2>
            <p class="text-sm text-stone-500 mt-0.5">
                Posisi kas, antrean persetujuan pinjaman, dan pemantauan angsuran jatuh tempo.
            </p>
        </div>
        <div class="flex items-center gap-6 text-xs sm:text-sm">
            <div>
                <p class="text-[11px] uppercase tracking-wider text-stone-400 font-medium">Masuk Bulan Ini</p>
                <p class="font-semibold text-emerald-800 tabular-nums mt-0.5">
                    + Rp {{ number_format($summary['cash_in_this_month'], 0, ',', '.') }}
                </p>
            </div>
            <div class="h-7 w-px bg-stone-200"></div>
            <div>
                <p class="text-[11px] uppercase tracking-wider text-stone-400 font-medium">Keluar Bulan Ini</p>
                <p class="font-semibold text-rose-700 tabular-nums mt-0.5">
                    - Rp {{ number_format($summary['cash_out_this_month'], 0, ',', '.') }}
                </p>
            </div>
        </div>
    </div>

    <!-- Strip Buku Besar Pengawasan -->
    <div class="bg-white border border-stone-200 rounded-lg grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-stone-200">
        <div class="p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Saldo Kas Koperasi</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-stone-950 tabular-nums">
                Rp {{ number_format($summary['cash_balance'], 0, ',', '.') }}
            </p>
            <p class="mt-1.5 text-xs text-stone-500">Kas operasional tersedia</p>
        </div>

        <div class="p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Simpanan Terhimpun</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-900 tabular-nums">
                Rp {{ number_format($summary['total_savings'], 0, ',', '.') }}
            </p>
            <p class="mt-1.5 text-xs text-stone-500 tabular-nums">{{ $summary['active_members'] }} anggota aktif</p>
        </div>

        <div class="p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Sisa Pokok Pinjaman</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-stone-950 tabular-nums">
                Rp {{ number_format($summary['outstanding_principal'], 0, ',', '.') }}
            </p>
            <p class="mt-1.5 text-xs text-stone-500 tabular-nums">{{ $summary['active_loans_count'] }} pinjaman berjalan</p>
        </div>

        <div class="p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Perlu Keputusan</p>
            <p class="mt-2 text-2xl font-bold tracking-tight tabular-nums {{ $summary['pending_loans_count'] > 0 ? 'text-amber-800' : 'text-stone-950' }}">
                {{ $summary['pending_loans_count'] }}
                <span class="text-sm font-normal text-stone-500">pengajuan</span>
            </p>
            <p class="mt-1.5 text-xs tabular-nums {{ $summary['overdue_installments_count'] > 0 ? 'text-rose-700 font-semibold' : 'text-stone-500' }}">
                {{ $summary['overdue_installments_count'] }} angsuran terlambat
            </p>
        </div>
    </div>

    <!-- Workspace 7 : 5 -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Antrean Persetujuan Pinjaman -->
        <div class="lg:col-span-7 bg-white border border-stone-200 rounded-lg overflow-hidden">
            <div class="px-5 py-3.5 border-b border-stone-200 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-stone-900">Antrean Persetujuan Pinjaman</h3>
                <span class="font-mono text-xs font-medium text-amber-800 tabular-nums">
                    {{ $summary['pending_loans_count'] }} pending
                </span>
            </div>

            @if ($summary['pending_loans']->isEmpty())
                <div class="px-5 py-10 text-center text-sm text-stone-500">
                    Tidak ada pengajuan pinjaman yang menunggu persetujuan.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-stone-200 bg-stone-50/70 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                                <th class="px-5 py-2.5 text-left">Kode / Tanggal</th>
                                <th class="px-3 py-2.5 text-left">Anggota</th>
                                <th class="px-3 py-2.5 text-right">Tenor</th>
                                <th class="px-5 py-2.5 text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($summary['pending_loans'] as $loan)
                                <tr class="hover:bg-stone-50/70 transition-colors">
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        <p class="font-mono text-xs font-medium text-stone-900">{{ $loan->loan_code }}</p>
                                        <p class="font-mono text-[11px] text-stone-400 tabular-nums">{{ $loan->applied_at?->format('d/m/Y') }}</p>
                                    </td>
                                    <td class="px-3 py-3">
                                        <p class="font-medium text-stone-900">{{ $loan->member?->user?->name ?? '-' }}</p>
                                        <p class="text-xs text-stone-500 truncate max-w-[200px]">
                                            {{ $loan->purpose ?: 'Tanpa keterangan keperluan' }}
                                        </p>
                                    </td>
                                    <td class="px-3 py-3 text-right whitespace-nowrap text-stone-600 tabular-nums">
                                        {{ $loan->tenor_months }} bln
                                    </td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap font-semibold text-stone-900 tabular-nums">
                                        Rp {{ number_format((float) $loan->amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Angsuran Terlambat -->
        <div class="lg:col-span-5 bg-white border border-stone-200 rounded-lg overflow-hidden">
            <div class="px-5 py-3.5 border-b border-stone-200 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-stone-900">Angsuran Melewati Jatuh Tempo</h3>
                <span class="font-mono text-xs font-medium tabular-nums {{ $summary['overdue_installments_count'] > 0 ? 'text-rose-700' : 'text-emerald-800' }}">
                    {{ $summary['overdue_installments_count'] }} terlambat
                </span>
            </div>

            @if ($summary['overdue_installments']->isEmpty())
                <div class="px-5 py-10 text-center text-sm text-stone-500">
                    Seluruh angsuran aktif berstatus lancar.
                </div>
            @else
                <div class="divide-y divide-stone-100">
                    @foreach ($summary['overdue_installments'] as $installment)
                        <div class="px-5 py-3.5 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-stone-900 truncate">
                                    {{ $installment->loan?->member?->user?->name ?? '-' }}
                                </p>
                                <p class="text-xs text-stone-500 mt-0.5">
                                    <span class="font-mono">{{ $installment->loan?->loan_code }}</span>
                                    &middot; Angsuran ke-{{ $installment->installment_number }}
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-sm font-semibold text-rose-700 tabular-nums">
                                    Rp {{ number_format((float) $installment->principal_amount + (float) $installment->interest_amount, 0, ',', '.') }}
                                </p>
                                <p class="font-mono text-[11px] text-rose-600 tabular-nums">
                                    JT: {{ $installment->due_date?->format('d/m/Y') }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
