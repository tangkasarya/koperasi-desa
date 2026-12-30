<div class="space-y-6">
    @if (! $member)
        <div class="bg-white border border-amber-300 border-l-4 border-l-amber-600 rounded-r-lg p-6">
            <h2 class="text-base font-semibold text-stone-900">Profil Keanggotaan Belum Terhubung</h2>
            <p class="text-sm mt-1 text-stone-600">Hubungi Admin Bendahara untuk menghubungkan akun Anda dengan data anggota.</p>
        </div>
    @else
        <div class="pb-4 border-b border-stone-200 flex flex-col sm:flex-row sm:items-end justify-between gap-2">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-stone-900">Buku Simpanan Saya</h2>
                <p class="text-sm text-stone-500 mt-0.5">
                    Kode Anggota: <span class="font-mono font-medium text-stone-700">{{ $member->member_code }}</span>
                </p>
            </div>
        </div>

        <div class="bg-white border border-stone-200 rounded-lg grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-stone-200">
            <div class="p-5 bg-emerald-950/[0.02]">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-900">Total Simpanan</p>
                <p class="mt-2 text-2xl font-bold text-emerald-950 tabular-nums">
                    Rp {{ number_format($balances['total'], 0, ',', '.') }}
                </p>
            </div>
            <div class="p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Simpanan Pokok</p>
                <p class="mt-2 text-xl font-bold text-stone-900 tabular-nums">
                    Rp {{ number_format($balances['pokok'], 0, ',', '.') }}
                </p>
            </div>
            <div class="p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Simpanan Wajib</p>
                <p class="mt-2 text-xl font-bold text-stone-900 tabular-nums">
                    Rp {{ number_format($balances['wajib'], 0, ',', '.') }}
                </p>
            </div>
            <div class="p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Simpanan Sukarela</p>
                <p class="mt-2 text-xl font-bold text-stone-900 tabular-nums">
                    Rp {{ number_format($balances['sukarela'], 0, ',', '.') }}
                </p>
            </div>
        </div>

        <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
            <div class="px-5 py-3.5 border-b border-stone-200 bg-stone-50/50 flex flex-wrap items-center justify-between gap-3">
                <h3 class="text-sm font-semibold text-stone-900">Riwayat Mutasi Simpanan</h3>
                <div class="flex flex-wrap items-center gap-2">
                    <select wire:model.live="typeFilter" class="bg-white border-stone-300 text-stone-700 rounded-md text-sm py-1.5">
                        <option value="">Semua Jenis</option>
                        <option value="pokok">Pokok</option>
                        <option value="wajib">Wajib</option>
                        <option value="sukarela">Sukarela</option>
                    </select>
                    <select wire:model.live="monthFilter" class="bg-white border-stone-300 text-stone-700 rounded-md text-sm py-1.5">
                        <option value="">Semua Bulan</option>
                        @foreach (range(1, 12) as $m)
                            <option value="{{ $m }}">{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="yearFilter" class="bg-white border-stone-300 text-stone-700 rounded-md text-sm py-1.5">
                        <option value="">Semua Tahun</option>
                        @foreach ($years as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if ($transactions->isEmpty())
                <div class="px-5 py-12 text-center text-sm text-stone-500">
                    Belum ada riwayat mutasi simpanan pada periode ini.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-stone-200 bg-stone-50/70 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                                <th class="px-5 py-2.5 text-left">Tanggal</th>
                                <th class="px-3 py-2.5 text-left">Transaksi</th>
                                <th class="px-3 py-2.5 text-left">Keterangan</th>
                                <th class="px-3 py-2.5 text-right">Nominal</th>
                                <th class="px-5 py-2.5 text-right">Saldo Akhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($transactions as $tx)
                                <tr class="hover:bg-stone-50/70 {{ $tx->is_void ? 'opacity-60' : '' }}">
                                    <td class="px-5 py-3.5 whitespace-nowrap font-mono text-xs text-stone-600 tabular-nums">
                                        {{ $tx->transaction_date?->format('d/m/Y') }}
                                    </td>
                                    <td class="px-3 py-3.5 whitespace-nowrap">
                                        <p class="font-medium text-stone-800 {{ $tx->is_void ? 'line-through' : '' }}">
                                            {{ $tx->direction === 'in' ? 'Setor' : 'Tarik' }} {{ ucfirst($tx->type) }}
                                        </p>
                                        @if ($tx->type === 'wajib' && $tx->period_month && $tx->period_year)
                                            <p class="font-mono text-[11px] text-stone-500 tabular-nums">
                                                Periode {{ str_pad((string) $tx->period_month, 2, '0', STR_PAD_LEFT) }}/{{ $tx->period_year }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5 text-xs text-stone-600">
                                        @if ($tx->is_void)
                                            <span class="font-semibold text-rose-700">VOID:</span> {{ $tx->void_reason }}
                                        @else
                                            {{ $tx->notes ?: '-' }}
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5 whitespace-nowrap text-right font-semibold tabular-nums {{ $tx->is_void ? 'text-stone-400 line-through' : ($tx->direction === 'in' ? 'text-emerald-800' : 'text-rose-700') }}">
                                        {{ $tx->direction === 'in' ? '+' : '-' }} Rp {{ number_format((float) $tx->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-right font-mono text-xs text-stone-700 tabular-nums">
                                        {{ $tx->is_void ? '-' : 'Rp ' . number_format((float) $tx->balance_after, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($transactions->hasPages())
                    <div class="px-5 py-3.5 border-t border-stone-200 bg-stone-50/40">
                        {{ $transactions->links() }}
                    </div>
                @endif
            @endif
        </div>
    @endif
</div>
