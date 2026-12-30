<div class="space-y-6">
    <div class="pb-4 border-b border-stone-200">
        <h2 class="text-xl font-bold tracking-tight text-stone-900">Buku Kas Koperasi</h2>
        <p class="text-sm text-stone-500 mt-0.5">Pengawasan arus kas masuk dan keluar koperasi (read-only).</p>
    </div>

    <div class="bg-white border border-stone-200 rounded-lg grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-stone-200">
        <div class="p-4 sm:p-5 bg-emerald-950/[0.02]">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-900">Saldo Kas Keseluruhan</p>
            <p class="mt-1.5 text-xl font-bold text-emerald-950 tabular-nums">Rp {{ number_format($summary['overall_balance'], 0, ',', '.') }}</p>
        </div>
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Kas Masuk (Filter)</p>
            <p class="mt-1.5 text-xl font-bold text-emerald-800 tabular-nums">+ Rp {{ number_format($summary['total_in'], 0, ',', '.') }}</p>
        </div>
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Kas Keluar (Filter)</p>
            <p class="mt-1.5 text-xl font-bold text-rose-700 tabular-nums">- Rp {{ number_format($summary['total_out'], 0, ',', '.') }}</p>
        </div>
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Selisih Bersih (Filter)</p>
            <p class="mt-1.5 text-xl font-bold text-stone-950 tabular-nums">Rp {{ number_format($summary['net_filtered'], 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-stone-200 bg-stone-50/50 flex flex-wrap items-center gap-2.5">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari keterangan transaksi kas..." class="flex-1 min-w-[200px] bg-white border-stone-300 text-stone-900 rounded-md text-sm py-2">
            <select wire:model.live="typeFilter" class="bg-white border-stone-300 text-stone-700 rounded-md text-sm py-2">
                <option value="">Masuk &amp; Keluar</option>
                <option value="in">Kas Masuk</option>
                <option value="out">Kas Keluar</option>
            </select>
            <select wire:model.live="categoryFilter" class="bg-white border-stone-300 text-stone-700 rounded-md text-sm py-2">
                <option value="">Semua Kategori</option>
                <option value="simpanan">Simpanan</option>
                <option value="pencairan_pinjaman">Pencairan Pinjaman</option>
                <option value="angsuran">Angsuran</option>
                <option value="operasional">Operasional</option>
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

        @if ($cashFlows->isEmpty())
            <div class="px-5 py-12 text-center text-sm text-stone-500">Belum ada transaksi buku kas tercatat.</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-stone-200 bg-stone-50/70 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <th class="px-5 py-2.5 text-left">Tanggal</th>
                            <th class="px-3 py-2.5 text-left">Kategori</th>
                            <th class="px-3 py-2.5 text-left">Keterangan</th>
                            <th class="px-5 py-2.5 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($cashFlows as $flow)
                            <tr class="hover:bg-stone-50/70 {{ $flow->is_void ? 'opacity-60' : '' }}">
                                <td class="px-5 py-3.5 whitespace-nowrap font-mono text-xs text-stone-600 tabular-nums">{{ $flow->transaction_date?->format('d/m/Y') }}</td>
                                <td class="px-3 py-3.5 whitespace-nowrap capitalize text-stone-700">{{ str_replace('_', ' ', $flow->category) }}</td>
                                <td class="px-3 py-3.5 text-stone-800 {{ $flow->is_void ? 'line-through' : '' }}">
                                    {{ $flow->description }}
                                    @if ($flow->is_void)
                                        <span class="ml-1 text-[11px] font-semibold text-rose-700">(VOID)</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right font-semibold tabular-nums {{ $flow->is_void ? 'text-stone-400 line-through' : ($flow->type === 'in' ? 'text-emerald-800' : 'text-rose-700') }}">
                                    {{ $flow->type === 'in' ? '+' : '-' }} Rp {{ number_format((float) $flow->amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($cashFlows->hasPages())
                <div class="px-5 py-3.5 border-t border-stone-200 bg-stone-50/40">
                    {{ $cashFlows->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
