@php
    $totalSavings = max($summary['total_savings'], 0);
    $pokokPct = $totalSavings > 0 ? round(($summary['savings_breakdown']['pokok'] / $totalSavings) * 100, 1) : 0;
    $wajibPct = $totalSavings > 0 ? round(($summary['savings_breakdown']['wajib'] / $totalSavings) * 100, 1) : 0;
    $sukarelaPct = $totalSavings > 0 ? max(0, round(100 - $pokokPct - $wajibPct, 1)) : 0;
@endphp

<div class="space-y-6">
    <!-- Baris Judul & Arus Kas Bulan Berjalan -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-4 border-b border-stone-200">
        <div>
            <h2 class="text-xl font-bold tracking-tight text-stone-900">Ikhtisar Keuangan Koperasi</h2>
            <p class="text-sm text-stone-500 mt-0.5">
                Posisi buku kas, penghimpunan simpanan, dan penyaluran pinjaman aktif.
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

    <!-- Strip Buku Besar Utama (Satu Kontainer Terbagi Hairline) -->
    <div class="bg-white border border-stone-200 rounded-lg grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-stone-200">
        <div class="p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Saldo Kas Koperasi</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-stone-950 tabular-nums">
                Rp {{ number_format($summary['cash_balance'], 0, ',', '.') }}
            </p>
            <p class="mt-1.5 text-xs text-stone-500">Akumulasi buku kas aktif</p>
        </div>

        <div class="p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Simpanan Anggota</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-900 tabular-nums">
                Rp {{ number_format($summary['total_savings'], 0, ',', '.') }}
            </p>
            <p class="mt-1.5 text-xs text-stone-500">Pokok, wajib, dan sukarela</p>
        </div>

        <div class="p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Sisa Pokok Piutang</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-stone-950 tabular-nums">
                Rp {{ number_format($summary['outstanding_principal'], 0, ',', '.') }}
            </p>
            <p class="mt-1.5 text-xs text-stone-500 tabular-nums">
                {{ $summary['active_loans_count'] }} pinjaman aktif
                @if ($summary['overdue_installments_count'] > 0)
                    &middot; <span class="text-rose-700 font-semibold">{{ $summary['overdue_installments_count'] }} telat</span>
                @endif
            </p>
        </div>

        <div class="p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Keanggotaan &amp; Antrean</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-stone-950 tabular-nums">
                {{ $summary['active_members'] }}
                <span class="text-sm font-normal text-stone-500">/ {{ $summary['total_members'] }} aktif</span>
            </p>
            <p class="mt-1.5 text-xs tabular-nums {{ $summary['pending_loans_count'] > 0 ? 'text-amber-800 font-semibold' : 'text-stone-500' }}">
                {{ $summary['pending_loans_count'] }} pengajuan menunggu persetujuan
            </p>
        </div>
    </div>

    <!-- Workspace Asimetris 7 : 5 -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Kolom Utama (7): Mutasi Buku Kas + Komposisi Simpanan -->
        <div class="lg:col-span-7 space-y-6">
            <!-- Tabel Buku Kas Terbaru -->
            <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3.5 border-b border-stone-200 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-stone-900">Mutasi Buku Kas Terbaru</h3>
                    <span class="text-xs text-stone-500">5 entri terakhir</span>
                </div>

                @if ($summary['recent_cash_flows']->isEmpty())
                    <div class="px-5 py-10 text-center text-sm text-stone-500">
                        Belum ada transaksi tercatat di buku kas.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-stone-200 bg-stone-50/70 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                                    <th class="px-5 py-2.5 text-left">Tanggal</th>
                                    <th class="px-3 py-2.5 text-left">Keterangan</th>
                                    <th class="px-5 py-2.5 text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @foreach ($summary['recent_cash_flows'] as $flow)
                                    <tr class="hover:bg-stone-50/70 transition-colors">
                                        <td class="px-5 py-3 whitespace-nowrap font-mono text-xs text-stone-500 tabular-nums">
                                            {{ $flow->transaction_date?->format('d/m/Y') }}
                                        </td>
                                        <td class="px-3 py-3">
                                            <p class="text-stone-800 font-medium leading-snug">{{ $flow->description }}</p>
                                            <p class="text-xs text-stone-500 capitalize mt-0.5">
                                                {{ str_replace('_', ' ', $flow->category) }}
                                            </p>
                                        </td>
                                        <td class="px-5 py-3 whitespace-nowrap text-right font-semibold tabular-nums {{ $flow->type === 'in' ? 'text-emerald-800' : 'text-rose-700' }}">
                                            {{ $flow->type === 'in' ? '+' : '-' }} Rp {{ number_format((float) $flow->amount, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- Komposisi Simpanan Aktif -->
            <div class="bg-white border border-stone-200 rounded-lg p-5">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-semibold text-stone-900">Komposisi Simpanan Aktif</h3>
                    <span class="text-xs font-mono text-stone-500 tabular-nums">
                        Total Rp {{ number_format($summary['total_savings'], 0, ',', '.') }}
                    </span>
                </div>

                <!-- Bar Proporsi -->
                <div class="h-2 w-full rounded-full bg-stone-100 overflow-hidden flex">
                    @if ($totalSavings > 0)
                        <div class="bg-emerald-900 h-full" style="width: {{ $pokokPct }}%"></div>
                        <div class="bg-emerald-600 h-full" style="width: {{ $wajibPct }}%"></div>
                        <div class="bg-stone-400 h-full" style="width: {{ $sukarelaPct }}%"></div>
                    @endif
                </div>

                <dl class="mt-4 divide-y divide-stone-100 text-sm">
                    <div class="py-2 flex items-center justify-between">
                        <dt class="flex items-center gap-2 text-stone-600">
                            <span class="w-2.5 h-2.5 rounded-sm bg-emerald-900"></span>
                            Simpanan Pokok
                        </dt>
                        <dd class="font-semibold text-stone-900 tabular-nums">
                            Rp {{ number_format($summary['savings_breakdown']['pokok'], 0, ',', '.') }}
                            <span class="text-xs font-normal text-stone-400 ml-1">({{ $pokokPct }}%)</span>
                        </dd>
                    </div>
                    <div class="py-2 flex items-center justify-between">
                        <dt class="flex items-center gap-2 text-stone-600">
                            <span class="w-2.5 h-2.5 rounded-sm bg-emerald-600"></span>
                            Simpanan Wajib
                        </dt>
                        <dd class="font-semibold text-stone-900 tabular-nums">
                            Rp {{ number_format($summary['savings_breakdown']['wajib'], 0, ',', '.') }}
                            <span class="text-xs font-normal text-stone-400 ml-1">({{ $wajibPct }}%)</span>
                        </dd>
                    </div>
                    <div class="py-2 flex items-center justify-between">
                        <dt class="flex items-center gap-2 text-stone-600">
                            <span class="w-2.5 h-2.5 rounded-sm bg-stone-400"></span>
                            Simpanan Sukarela
                        </dt>
                        <dd class="font-semibold text-stone-900 tabular-nums">
                            Rp {{ number_format($summary['savings_breakdown']['sukarela'], 0, ',', '.') }}
                            <span class="text-xs font-normal text-stone-400 ml-1">({{ $sukarelaPct }}%)</span>
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        <!-- Kolom Sekunder (5): Pengajuan Menunggu & Log Aktivitas -->
        <div class="lg:col-span-5 space-y-6">
            <!-- Antrean Pinjaman Pending -->
            <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3.5 border-b border-stone-200 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-stone-900">Pengajuan Menunggu</h3>
                    <span class="font-mono text-xs font-medium text-amber-800 tabular-nums">
                        {{ $summary['pending_loans_count'] }} pending
                    </span>
                </div>

                @if ($summary['pending_loans']->isEmpty())
                    <div class="px-5 py-8 text-center text-sm text-stone-500">
                        Tidak ada pengajuan pinjaman tertunda.
                    </div>
                @else
                    <div class="divide-y divide-stone-100">
                        @foreach ($summary['pending_loans'] as $loan)
                            <div class="px-5 py-3.5 flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-stone-900 truncate">
                                        {{ $loan->member?->user?->name ?? '-' }}
                                    </p>
                                    <p class="text-xs text-stone-500 mt-0.5">
                                        <span class="font-mono">{{ $loan->loan_code }}</span>
                                        &middot; {{ $loan->tenor_months }} bln
                                        &middot; {{ $loan->applied_at?->format('d/m/Y') }}
                                    </p>
                                </div>
                                <div class="text-right shrink-0">
                                    <p class="text-sm font-semibold text-stone-900 tabular-nums">
                                        Rp {{ number_format((float) $loan->amount, 0, ',', '.') }}
                                    </p>
                                    <span class="inline-flex items-center gap-1 text-[11px] font-medium text-amber-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                                        Menunggu
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Log Aktivitas -->
            <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3.5 border-b border-stone-200 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-stone-900">Log Aktivitas Sistem</h3>
                    <span class="text-xs text-stone-500">Terbaru</span>
                </div>

                @if ($summary['recent_activities']->isEmpty())
                    <div class="px-5 py-8 text-center text-sm text-stone-500">
                        Belum ada catatan aktivitas sistem.
                    </div>
                @else
                    <div class="divide-y divide-stone-100">
                        @foreach ($summary['recent_activities'] as $log)
                            <div class="px-5 py-3 space-y-1">
                                <div class="flex items-center justify-between gap-2 text-[11px]">
                                    <span class="font-mono font-medium text-stone-700">{{ $log->action }}</span>
                                    <span class="font-mono text-stone-400 tabular-nums">
                                        {{ $log->created_at?->format('d/m H:i') }}
                                    </span>
                                </div>
                                <p class="text-xs text-stone-600 leading-relaxed">{{ $log->description }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
