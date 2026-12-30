<div class="space-y-6">
    @if ($summary === null)
        <div class="bg-white border border-amber-300 border-l-4 border-l-amber-600 rounded-r-lg p-6">
            <h2 class="text-base font-semibold text-stone-900">Profil Keanggotaan Belum Terhubung</h2>
            <p class="text-sm mt-1 text-stone-600">
                Akun Anda belum terhubung dengan data keanggotaan koperasi. Hubungi Admin Bendahara untuk melengkapi pendaftaran anggota.
            </p>
        </div>
    @else
        <!-- Header Identitas Anggota -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-4 border-b border-stone-200">
            <div>
                <p class="font-mono text-xs text-stone-500">
                    {{ $summary['member']->member_code }} &middot; Bergabung {{ $summary['member']->join_date?->format('d/m/Y') }}
                </p>
                <h2 class="text-xl font-bold tracking-tight text-stone-900 mt-0.5">{{ auth()->user()->name }}</h2>
            </div>
            <div class="sm:text-right">
                <p class="text-[11px] uppercase tracking-wider text-stone-500 font-medium">Batas Plafon Pinjaman</p>
                <p class="text-lg font-bold text-emerald-900 tabular-nums mt-0.5">
                    Rp {{ number_format($summary['max_plafon'], 0, ',', '.') }}
                </p>
            </div>
        </div>

        <!-- Strip Buku Simpanan Anggota -->
        <div class="bg-white border border-stone-200 rounded-lg grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-stone-200">
            <div class="p-5 bg-emerald-950/[0.02]">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-900">Total Simpanan Saya</p>
                <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-950 tabular-nums">
                    Rp {{ number_format($summary['balances']['total'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs text-stone-500">Akumulasi seluruh simpanan aktif</p>
            </div>

            <div class="p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Simpanan Pokok</p>
                <p class="mt-2 text-xl font-bold tracking-tight text-stone-900 tabular-nums">
                    Rp {{ number_format($summary['balances']['pokok'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs text-stone-500">Setoran awal keanggotaan</p>
            </div>

            <div class="p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Simpanan Wajib</p>
                <p class="mt-2 text-xl font-bold tracking-tight text-stone-900 tabular-nums">
                    Rp {{ number_format($summary['balances']['wajib'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs text-stone-500">Iuran rutin bulanan</p>
            </div>

            <div class="p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Simpanan Sukarela</p>
                <p class="mt-2 text-xl font-bold tracking-tight text-stone-900 tabular-nums">
                    Rp {{ number_format($summary['balances']['sukarela'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs text-stone-500">Saldo yang dapat ditarik</p>
            </div>
        </div>

        <!-- Workspace 5 : 7 -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Status Pinjaman (5) -->
            <div class="lg:col-span-5 bg-white border border-stone-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3.5 border-b border-stone-200 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-stone-900">Status Pinjaman</h3>
                    @if ($summary['ongoing_loan'])
                        <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $summary['ongoing_loan']->status === 'active' ? 'text-emerald-800' : 'text-amber-800' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $summary['ongoing_loan']->status === 'active' ? 'bg-emerald-700' : 'bg-amber-600' }}"></span>
                            {{ $summary['ongoing_loan']->status === 'active' ? 'Aktif' : 'Menunggu Persetujuan' }}
                        </span>
                    @endif
                </div>

                @if (! $summary['ongoing_loan'])
                    <div class="px-5 py-10 text-center text-sm text-stone-500">
                        Anda tidak memiliki pinjaman aktif maupun pengajuan yang sedang diproses.
                    </div>
                @else
                    @php
                        $loan = $summary['ongoing_loan'];
                        $progressPct = $loan->tenor_months > 0
                            ? round(($summary['paid_installments_count'] / $loan->tenor_months) * 100)
                            : 0;
                    @endphp
                    <div class="p-5 space-y-5">
                        <dl class="divide-y divide-stone-100 text-sm">
                            <div class="py-2 flex items-center justify-between">
                                <dt class="text-stone-500">Kode Pinjaman</dt>
                                <dd class="font-mono font-semibold text-stone-900">{{ $loan->loan_code }}</dd>
                            </div>
                            <div class="py-2 flex items-center justify-between">
                                <dt class="text-stone-500">Nominal Pokok</dt>
                                <dd class="font-semibold text-stone-900 tabular-nums">
                                    Rp {{ number_format((float) $loan->amount, 0, ',', '.') }}
                                </dd>
                            </div>
                            <div class="py-2 flex items-center justify-between">
                                <dt class="text-stone-500">Tenor &amp; Bunga Flat</dt>
                                <dd class="font-medium text-stone-900 tabular-nums">
                                    {{ $loan->tenor_months }} bln ({{ number_format((float) $loan->interest_rate, 2, ',', '.') }}%/bln)
                                </dd>
                            </div>
                        </dl>

                        @if ($loan->status === 'active')
                            <div>
                                <div class="flex items-center justify-between text-xs mb-1.5">
                                    <span class="text-stone-500">Progres Pelunasan</span>
                                    <span class="font-mono font-medium text-stone-800 tabular-nums">
                                        {{ $summary['paid_installments_count'] }} / {{ $loan->tenor_months }} angsuran
                                    </span>
                                </div>
                                <div class="h-1.5 w-full bg-stone-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-emerald-900" style="width: {{ $progressPct }}%"></div>
                                </div>
                            </div>

                            @if ($summary['next_installment'])
                                @php
                                    $isLate = $summary['next_installment_penalty']['late_days'] > 0;
                                @endphp
                                <div class="rounded-md p-4 border {{ $isLate ? 'border-rose-200 border-l-4 border-l-rose-700 bg-rose-50/50' : 'border-stone-200 bg-stone-50/70' }}">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-semibold {{ $isLate ? 'text-rose-800' : 'text-stone-700' }}">
                                            Angsuran ke-{{ $summary['next_installment']->installment_number }}
                                        </span>
                                        <span class="font-mono text-stone-500 tabular-nums">
                                            JT: {{ $summary['next_installment']->due_date?->format('d/m/Y') }}
                                        </span>
                                    </div>
                                    <p class="mt-2 text-xl font-bold text-stone-950 tabular-nums">
                                        Rp {{ number_format($summary['next_installment_penalty']['total_payable'], 0, ',', '.') }}
                                    </p>
                                    @if ($isLate)
                                        <p class="mt-1 text-xs text-rose-700 font-medium tabular-nums">
                                            Terlambat {{ $summary['next_installment_penalty']['late_days'] }} hari &middot; denda Rp {{ number_format($summary['next_installment_penalty']['penalty_amount'], 0, ',', '.') }}
                                        </p>
                                    @else
                                        <p class="mt-1 text-xs text-stone-500 tabular-nums">
                                            Sisa total tagihan berjalan: Rp {{ number_format($summary['remaining_loan_balance'], 0, ',', '.') }}
                                        </p>
                                    @endif
                                </div>
                            @endif
                        @endif
                    </div>
                @endif
            </div>

            <!-- Tabel Mutasi Simpanan Terbaru (7) -->
            <div class="lg:col-span-7 bg-white border border-stone-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3.5 border-b border-stone-200 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-stone-900">Mutasi Simpanan Terbaru</h3>
                    <span class="text-xs text-stone-500">5 transaksi terakhir</span>
                </div>

                @if ($summary['recent_savings']->isEmpty())
                    <div class="px-5 py-10 text-center text-sm text-stone-500">
                        Belum ada transaksi simpanan pada akun Anda.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-stone-200 bg-stone-50/70 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                                    <th class="px-5 py-2.5 text-left">Tanggal</th>
                                    <th class="px-3 py-2.5 text-left">Transaksi</th>
                                    <th class="px-3 py-2.5 text-right">Nominal</th>
                                    <th class="px-5 py-2.5 text-right">Saldo Akhir</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @foreach ($summary['recent_savings'] as $tx)
                                    <tr class="hover:bg-stone-50/70 transition-colors {{ $tx->is_void ? 'opacity-55' : '' }}">
                                        <td class="px-5 py-3 whitespace-nowrap font-mono text-xs text-stone-500 tabular-nums">
                                            {{ $tx->transaction_date?->format('d/m/Y') }}
                                        </td>
                                        <td class="px-3 py-3">
                                            <p class="font-medium text-stone-800 {{ $tx->is_void ? 'line-through' : '' }}">
                                                {{ $tx->direction === 'in' ? 'Setor' : 'Tarik' }} {{ ucfirst($tx->type) }}
                                            </p>
                                            @if ($tx->is_void)
                                                <p class="text-[11px] text-rose-700 font-medium">Dibatalkan (Void)</p>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 whitespace-nowrap text-right font-semibold tabular-nums {{ $tx->is_void ? 'text-stone-400 line-through' : ($tx->direction === 'in' ? 'text-emerald-800' : 'text-rose-700') }}">
                                            {{ $tx->direction === 'in' ? '+' : '-' }} Rp {{ number_format((float) $tx->amount, 0, ',', '.') }}
                                        </td>
                                        <td class="px-5 py-3 whitespace-nowrap text-right font-mono text-xs text-stone-700 tabular-nums">
                                            {{ $tx->is_void ? '-' : 'Rp ' . number_format((float) $tx->balance_after, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
