<div class="space-y-6">
    <!-- Header & Aksi Utama -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-4 border-b border-stone-200">
        <div>
            <h2 class="text-xl font-bold tracking-tight text-stone-900">Buku Kas Operasional</h2>
            <p class="text-sm text-stone-500 mt-0.5">
                Rekap otomatis dari transaksi simpanan/pinjaman serta pencatatan kas masuk dan keluar operasional manual.
            </p>
        </div>

        <button
            type="button"
            wire:click="openCreateModal"
            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-md bg-emerald-900 text-white text-sm font-semibold hover:bg-emerald-800 active:scale-95 transition-all shrink-0"
        >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Catat Kas Manual</span>
        </button>
    </div>

    <!-- Strip Ringkasan -->
    <div class="bg-white border border-stone-200 rounded-lg grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-stone-200">
        <div class="p-4 sm:p-5 bg-emerald-950/[0.02]">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-900">Saldo Kas Keseluruhan</p>
            <p class="mt-1.5 text-xl font-bold text-emerald-950 tabular-nums">
                Rp {{ number_format($summary['overall_balance'], 0, ',', '.') }}
            </p>
        </div>
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Kas Masuk (Filter)</p>
            <p class="mt-1.5 text-xl font-bold text-emerald-800 tabular-nums">
                + Rp {{ number_format($summary['total_in'], 0, ',', '.') }}
            </p>
        </div>
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Kas Keluar (Filter)</p>
            <p class="mt-1.5 text-xl font-bold text-rose-700 tabular-nums">
                - Rp {{ number_format($summary['total_out'], 0, ',', '.') }}
            </p>
        </div>
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Selisih Bersih (Filter)</p>
            <p class="mt-1.5 text-xl font-bold text-stone-950 tabular-nums">
                Rp {{ number_format($summary['net_filtered'], 0, ',', '.') }}
            </p>
        </div>
    </div>

    <!-- Tabel Buku Kas -->
    <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-stone-200 bg-stone-50/50 flex flex-wrap items-center gap-2.5">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari keterangan transaksi kas..."
                class="flex-1 min-w-[200px] bg-white border-stone-300 text-stone-900 placeholder-stone-400 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm py-2"
            >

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
                <option value="operasional">Operasional Manual</option>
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

            <select wire:model.live="voidFilter" class="bg-white border-stone-300 text-stone-700 rounded-md text-sm py-2">
                <option value="all">Semua Status</option>
                <option value="active">Aktif</option>
                <option value="void">Void</option>
            </select>
        </div>

        @if ($cashFlows->isEmpty())
            <div class="px-5 py-12 text-center text-sm text-stone-500">
                Belum ada catatan buku kas yang sesuai.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-stone-200 bg-stone-50/70 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <th class="px-5 py-2.5 text-left">Tanggal</th>
                            <th class="px-3 py-2.5 text-left">Kategori &amp; Sumber</th>
                            <th class="px-3 py-2.5 text-left">Keterangan</th>
                            <th class="px-3 py-2.5 text-right">Nominal</th>
                            <th class="px-5 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($cashFlows as $flow)
                            <tr wire:key="cf-{{ $flow->id }}" class="hover:bg-stone-50/70 {{ $flow->is_void ? 'opacity-60 bg-stone-50/60' : '' }}">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <p class="font-mono text-xs text-stone-800 tabular-nums">{{ $flow->transaction_date?->format('d/m/Y') }}</p>
                                    <p class="text-[11px] text-stone-400">{{ $flow->creator?->name ?? '-' }}</p>
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    <p class="font-medium text-stone-800 capitalize">{{ str_replace('_', ' ', $flow->category) }}</p>
                                    <p class="text-[11px] text-stone-400">
                                        {{ $flow->reference_type ? 'Otomatis' : 'Manual' }}
                                    </p>
                                </td>
                                <td class="px-3 py-3.5">
                                    <p class="text-stone-800 {{ $flow->is_void ? 'line-through' : '' }}">{{ $flow->description }}</p>
                                    @if ($flow->is_void)
                                        <span class="text-[11px] font-semibold text-rose-700">VOID</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap text-right font-semibold tabular-nums {{ $flow->is_void ? 'text-stone-400 line-through' : ($flow->type === 'in' ? 'text-emerald-800' : 'text-rose-700') }}">
                                    {{ $flow->type === 'in' ? '+' : '-' }} Rp {{ number_format((float) $flow->amount, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                    @if (! $flow->is_void && $flow->reference_type === null)
                                        <button
                                            type="button"
                                            wire:click="openVoidModal({{ $flow->id }})"
                                            title="Batalkan (Void) Kas Manual"
                                            aria-label="Void Kas Manual"
                                            class="p-1.5 rounded-md border border-rose-200/80 bg-rose-50/70 text-rose-700 hover:bg-rose-100 active:scale-95 transition-all"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" />
                                            </svg>
                                        </button>
                                    @elseif ($flow->is_void)
                                        <span class="text-[11px] font-mono text-stone-400">Void</span>
                                    @else
                                        <span class="text-[11px] text-stone-400" title="Dikelola otomatis dari transaksi asalnya">Terkunci</span>
                                    @endif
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

    <!-- Modal Catat Kas Operasional Manual -->
    <x-modal-dialog name="showCreateModal" max-width="lg">
        <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between shrink-0 bg-white">
            <div>
                <h3 class="text-base font-semibold text-stone-900">Catat Kas Operasional Manual</h3>
                <p class="text-xs text-stone-500 mt-0.5">Untuk biaya operasional (ATK, listrik, rapat) atau penerimaan operasional lainnya.</p>
            </div>
            <button type="button" wire:click="closeModals" class="p-1.5 rounded-md text-stone-400 hover:text-stone-700 hover:bg-stone-100">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form wire:submit="submitCreate" class="flex flex-col flex-1 min-h-0">
            <div class="p-6 space-y-4 overflow-y-auto flex-1">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="cf_type" value="Jenis Arus Kas *" />
                        <select wire:model="type" id="cf_type" class="mt-1 block w-full bg-white border-stone-300 text-stone-900 rounded-md text-sm">
                            <option value="out">Kas Keluar (Pengeluaran)</option>
                            <option value="in">Kas Masuk (Penerimaan)</option>
                        </select>
                    </div>

                    <div>
                        <x-input-label for="cf_date" value="Tanggal Transaksi *" />
                        <x-text-input wire:model="transaction_date" id="cf_date" type="date" class="mt-1 block w-full" required />
                        <x-input-error :messages="$errors->get('transaction_date')" class="mt-1" />
                    </div>
                </div>

                <div>
                    <x-input-label for="cf_amount" value="Nominal (Rp) *" />
                    <x-text-input wire:model="amount" id="cf_amount" type="number" step="100" min="1" class="mt-1 block w-full font-mono tabular-nums" placeholder="50000" required />
                    <x-input-error :messages="$errors->get('amount')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="cf_desc" value="Keterangan Transaksi *" />
                    <textarea wire:model="description" id="cf_desc" rows="2" required placeholder="Contoh: Pembelian buku kwitansi dan alat tulis kantor" class="mt-1 block w-full bg-white border-stone-300 text-stone-900 rounded-md text-sm"></textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-1" />
                </div>
            </div>

            <div class="px-6 py-3.5 bg-stone-50/80 border-t border-stone-200 flex items-center justify-end gap-2.5 shrink-0">
                <x-secondary-button wire:click="closeModals">Batal</x-secondary-button>
                <x-primary-button wire:loading.attr="disabled">Simpan Catatan Kas</x-primary-button>
            </div>
        </form>
    </x-modal-dialog>

    <!-- Modal Void Kas Manual -->
    <x-modal-dialog name="showVoidModal" max-width="md">
        <div class="p-6 space-y-3">
            <h3 class="text-base font-semibold text-stone-900">Batalkan (Void) Entri Buku Kas?</h3>
            <div class="rounded-md border border-rose-200 bg-rose-50/60 p-3 text-sm text-rose-950">
                {{ $voidSummaryText }}
            </div>
            <p class="text-xs text-stone-500">Entri tidak dihapus permanen, hanya ditandai VOID dan dikeluarkan dari hitungan saldo kas.</p>
        </div>
        <div class="px-6 py-3.5 bg-stone-50/80 border-t border-stone-200 flex items-center justify-end gap-2.5 shrink-0">
            <x-secondary-button wire:click="closeModals">Batal</x-secondary-button>
            <button type="button" wire:click="confirmVoid" class="inline-flex items-center justify-center px-4 py-2 rounded-md bg-rose-700 text-white text-sm font-semibold hover:bg-rose-800 active:scale-95 transition-all">
                Ya, Void Entri
            </button>
        </div>
    </x-modal-dialog>
</div>
