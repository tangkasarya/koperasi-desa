<div class="space-y-6">
    <div class="pb-4 border-b border-stone-200">
        <h2 class="text-xl font-bold tracking-tight text-stone-900">Data Simpanan Anggota</h2>
        <p class="text-sm text-stone-500 mt-0.5">
            Tampilan pengawasan (read-only) seluruh transaksi setoran, penarikan, dan pembatalan simpanan.
        </p>
    </div>

    <div class="bg-white border border-stone-200 rounded-lg grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-stone-200">
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Setoran Aktif</p>
            <p class="mt-1.5 text-xl font-bold text-emerald-900 tabular-nums">
                + Rp {{ number_format($summary['total_in'], 0, ',', '.') }}
            </p>
        </div>
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Penarikan Aktif</p>
            <p class="mt-1.5 text-xl font-bold text-rose-700 tabular-nums">
                - Rp {{ number_format($summary['total_out'], 0, ',', '.') }}
            </p>
        </div>
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Selisih Bersih</p>
            <p class="mt-1.5 text-xl font-bold text-stone-950 tabular-nums">
                Rp {{ number_format($summary['net'], 0, ',', '.') }}
            </p>
        </div>
    </div>

    <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-stone-200 bg-stone-50/50 flex flex-wrap items-center gap-2.5">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nama, kode anggota, atau catatan..."
                class="flex-1 min-w-[200px] bg-white border-stone-300 text-stone-900 placeholder-stone-400 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm py-2"
            >

            <select wire:model.live="typeFilter" class="bg-white border-stone-300 text-stone-700 rounded-md text-sm py-2">
                <option value="">Semua Jenis</option>
                <option value="pokok">Pokok</option>
                <option value="wajib">Wajib</option>
                <option value="sukarela">Sukarela</option>
            </select>

            <select wire:model.live="directionFilter" class="bg-white border-stone-300 text-stone-700 rounded-md text-sm py-2">
                <option value="">Setor &amp; Tarik</option>
                <option value="in">Setoran</option>
                <option value="out">Penarikan</option>
            </select>

            <select wire:model.live="monthFilter" class="bg-white border-stone-300 text-stone-700 rounded-md text-sm py-2">
                <option value="">Semua Bulan</option>
                @foreach (range(1, 12) as $m)
                    <option value="{{ $m }}">{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                @endforeach
            </select>

            <select wire:model.live="yearFilter" class="bg-white border-stone-300 text-stone-700 rounded-md text-sm py-2">
                <option value="">Semua Tahun</option>
                @foreach ($years as $y)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endforeach
            </select>
        </div>

        @if ($transactions->isEmpty())
            <div class="px-5 py-12 text-center text-sm text-stone-500">
                Belum ada transaksi simpanan tercatat.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-stone-200 bg-stone-50/70 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <th class="px-5 py-2.5 text-left">Tanggal</th>
                            <th class="px-3 py-2.5 text-left">Anggota</th>
                            <th class="px-3 py-2.5 text-left">Jenis</th>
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
                                    <p class="font-semibold text-stone-900">{{ $tx->member?->user?->name ?? '-' }}</p>
                                    <p class="font-mono text-[11px] text-stone-500">{{ $tx->member?->member_code ?? '-' }}</p>
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    <span class="font-medium text-stone-800 {{ $tx->is_void ? 'line-through' : '' }}">
                                        {{ $tx->direction === 'in' ? 'Setor' : 'Tarik' }} {{ ucfirst($tx->type) }}
                                    </span>
                                    @if ($tx->is_void)
                                        <span class="block text-[11px] font-semibold text-rose-700">VOID</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 text-xs text-stone-600">
                                    {{ $tx->is_void ? $tx->void_reason : ($tx->notes ?: '-') }}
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
</div>
