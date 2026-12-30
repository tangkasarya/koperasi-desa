<div class="space-y-6">
    <!-- Header & Aksi Utama -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-4 border-b border-stone-200">
        <div>
            <h2 class="text-xl font-bold tracking-tight text-stone-900">Transaksi Simpanan</h2>
            <p class="text-sm text-stone-500 mt-0.5">
                Catat setoran pokok, wajib, sukarela, penarikan sukarela, dan pembatalan (void) yang terhubung otomatis ke buku kas.
            </p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            <button
                type="button"
                wire:click="openWithdrawModal"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-md bg-white border border-rose-300 text-rose-700 text-sm font-semibold hover:bg-rose-50 active:scale-95 transition-all"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14" />
                </svg>
                <span>Tarik Sukarela</span>
            </button>

            <button
                type="button"
                wire:click="openDepositModal"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-md bg-emerald-900 text-white text-sm font-semibold hover:bg-emerald-800 active:scale-95 transition-all"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Setor Simpanan</span>
            </button>
        </div>
    </div>

    <!-- Strip Ringkasan Sesuai Filter -->
    <div class="bg-white border border-stone-200 rounded-lg grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-stone-200">
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Setoran (Aktif)</p>
            <p class="mt-1.5 text-xl font-bold text-emerald-900 tabular-nums">
                + Rp {{ number_format($summary['total_in'], 0, ',', '.') }}
            </p>
        </div>
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Penarikan (Aktif)</p>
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
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Jumlah Transaksi Aktif</p>
            <p class="mt-1.5 text-xl font-bold text-stone-900 tabular-nums">
                {{ $summary['count'] }} <span class="text-xs font-normal text-stone-500">entri</span>
            </p>
        </div>
    </div>

    <!-- Tabel Mutasi Simpanan -->
    <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
        <!-- Toolbar Filter -->
        <div class="px-5 py-3.5 border-b border-stone-200 bg-stone-50/50 flex flex-wrap items-center gap-2.5">
            <div class="relative flex-1 min-w-[200px]">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama, kode anggota, atau catatan..."
                    class="w-full bg-white border-stone-300 text-stone-900 placeholder-stone-400 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm pl-9 py-2"
                >
                <svg class="w-4 h-4 text-stone-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
            </div>

            <select wire:model.live="typeFilter" class="bg-white border-stone-300 text-stone-700 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm py-2">
                <option value="">Semua Jenis</option>
                <option value="pokok">Pokok</option>
                <option value="wajib">Wajib</option>
                <option value="sukarela">Sukarela</option>
            </select>

            <select wire:model.live="directionFilter" class="bg-white border-stone-300 text-stone-700 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm py-2">
                <option value="">Setor &amp; Tarik</option>
                <option value="in">Setoran Masuk</option>
                <option value="out">Penarikan Keluar</option>
            </select>

            <select wire:model.live="monthFilter" class="bg-white border-stone-300 text-stone-700 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm py-2">
                <option value="">Semua Bulan</option>
                @foreach (range(1, 12) as $m)
                    <option value="{{ $m }}">{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                @endforeach
            </select>

            <select wire:model.live="yearFilter" class="bg-white border-stone-300 text-stone-700 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm py-2">
                <option value="">Semua Tahun</option>
                @foreach ($years as $y)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endforeach
            </select>

            <select wire:model.live="voidFilter" class="bg-white border-stone-300 text-stone-700 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm py-2">
                <option value="all">Semua Status</option>
                <option value="active">Aktif Saja</option>
                <option value="void">Void Saja</option>
            </select>

            @if ($search !== '' || $typeFilter !== '' || $directionFilter !== '' || $monthFilter !== '' || $yearFilter !== '' || $voidFilter !== 'all')
                <button
                    type="button"
                    wire:click="resetFilters"
                    class="text-xs font-medium text-stone-600 hover:text-stone-900 underline underline-offset-2 px-2 py-1"
                >
                    Reset
                </button>
            @endif
        </div>

        @if ($transactions->isEmpty())
            <div class="px-5 py-12 text-center">
                <p class="text-sm font-medium text-stone-700">Belum ada transaksi simpanan yang sesuai.</p>
                <p class="text-xs text-stone-500 mt-1">Klik tombol "Setor Simpanan" untuk mencatat transaksi baru.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-stone-200 bg-stone-50/70 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <th class="px-5 py-2.5 text-left">Tanggal</th>
                            <th class="px-3 py-2.5 text-left">Anggota</th>
                            <th class="px-3 py-2.5 text-left">Jenis &amp; Periode</th>
                            <th class="px-3 py-2.5 text-left">Catatan</th>
                            <th class="px-3 py-2.5 text-right">Nominal</th>
                            <th class="px-3 py-2.5 text-right">Saldo Akhir</th>
                            <th class="px-5 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($transactions as $tx)
                            <tr wire:key="saving-{{ $tx->id }}" class="hover:bg-stone-50/70 transition-colors {{ $tx->is_void ? 'bg-stone-50/60 opacity-65' : '' }}">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <p class="font-mono text-xs text-stone-800 tabular-nums">{{ $tx->transaction_date?->format('d/m/Y') }}</p>
                                    <p class="text-[11px] text-stone-400">#{{ $tx->id }}</p>
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    <p class="font-semibold text-stone-900">{{ $tx->member?->user?->name ?? '-' }}</p>
                                    <p class="font-mono text-[11px] text-stone-500">{{ $tx->member?->member_code ?? '-' }}</p>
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
                                <td class="px-3 py-3.5 max-w-[220px]">
                                    @if ($tx->is_void)
                                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-rose-700">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                            VOID
                                        </span>
                                        <p class="text-xs text-rose-700/90 truncate" title="{{ $tx->void_reason }}">
                                            {{ $tx->void_reason }}
                                        </p>
                                    @else
                                        <p class="text-xs text-stone-600 truncate" title="{{ $tx->notes }}">
                                            {{ $tx->notes ?: '-' }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap text-right font-semibold tabular-nums {{ $tx->is_void ? 'text-stone-400 line-through' : ($tx->direction === 'in' ? 'text-emerald-800' : 'text-rose-700') }}">
                                    {{ $tx->direction === 'in' ? '+' : '-' }} Rp {{ number_format((float) $tx->amount, 0, ',', '.') }}
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap text-right font-mono text-xs text-stone-700 tabular-nums">
                                    {{ $tx->is_void ? '-' : 'Rp ' . number_format((float) $tx->balance_after, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                    @if (! $tx->is_void)
                                        <!-- Heroicons v2 Outline: no-symbol (Void = Merah) -->
                                        <button
                                            type="button"
                                            wire:click="openVoidModal({{ $tx->id }})"
                                            title="Batalkan (Void) Transaksi"
                                            aria-label="Batalkan Transaksi"
                                            class="p-1.5 rounded-md border border-rose-200/80 bg-rose-50/70 text-rose-700 hover:bg-rose-100 hover:border-rose-300 active:scale-95 transition-all duration-150"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" />
                                            </svg>
                                        </button>
                                    @else
                                        <span class="text-[11px] font-mono text-stone-400">Dibatalkan</span>
                                    @endif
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

    <!-- Modal Setor Simpanan -->
    <x-modal-dialog name="showDepositModal" max-width="lg">
        <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between shrink-0 bg-white">
            <div>
                <h3 class="text-base font-semibold text-stone-900">Catat Setoran Simpanan</h3>
                <p class="text-xs text-stone-500 mt-0.5">Otomatis tercatat ke buku kas masuk dan memperbarui saldo anggota.</p>
            </div>
            <button type="button" wire:click="closeModals" class="p-1.5 rounded-md text-stone-400 hover:text-stone-700 hover:bg-stone-100">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form wire:submit="submitDeposit" class="flex flex-col flex-1 min-h-0">
            <div class="p-6 space-y-4 overflow-y-auto flex-1">
                <div>
                    <x-input-label for="dep_member" value="Anggota Aktif *" />
                    <select
                        wire:model.live="depositMemberId"
                        id="dep_member"
                        required
                        class="mt-1 block w-full bg-white border-stone-300 text-stone-900 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm"
                    >
                        <option value="">-- Pilih Anggota --</option>
                        @foreach ($activeMembers as $m)
                            <option value="{{ $m->id }}">{{ $m->member_code }} — {{ $m->user?->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('depositMemberId')" class="mt-1" />
                </div>

                @if ($depositMemberBalances)
                    <div class="rounded-md border border-stone-200 bg-stone-50/70 p-3 grid grid-cols-3 gap-2 text-xs">
                        <div>
                            <p class="text-stone-500">Pokok</p>
                            <p class="font-semibold text-stone-900 tabular-nums">Rp {{ number_format($depositMemberBalances['pokok'], 0, ',', '.') }}</p>
                        </div>
                        <div>
                            <p class="text-stone-500">Wajib</p>
                            <p class="font-semibold text-stone-900 tabular-nums">Rp {{ number_format($depositMemberBalances['wajib'], 0, ',', '.') }}</p>
                        </div>
                        <div>
                            <p class="text-stone-500">Sukarela</p>
                            <p class="font-semibold text-emerald-900 tabular-nums">Rp {{ number_format($depositMemberBalances['sukarela'], 0, ',', '.') }}</p>
                        </div>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="dep_type" value="Jenis Simpanan *" />
                        <select
                            wire:model.live="depositType"
                            id="dep_type"
                            class="mt-1 block w-full bg-white border-stone-300 text-stone-900 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm"
                        >
                            <option value="pokok">Simpanan Pokok (1x)</option>
                            <option value="wajib">Simpanan Wajib (Bulanan)</option>
                            <option value="sukarela">Simpanan Sukarela</option>
                        </select>
                    </div>

                    <div>
                        <x-input-label for="dep_date" value="Tanggal Transaksi *" />
                        <x-text-input wire:model="depositDate" id="dep_date" type="date" class="mt-1 block w-full" required />
                        <x-input-error :messages="$errors->get('depositDate')" class="mt-1" />
                    </div>
                </div>

                @if ($depositType === 'wajib')
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="dep_month" value="Periode Bulan *" />
                            <select wire:model="depositPeriodMonth" id="dep_month" class="mt-1 block w-full bg-white border-stone-300 text-stone-900 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm">
                                @foreach (range(1, 12) as $m)
                                    <option value="{{ $m }}">{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="dep_year" value="Periode Tahun *" />
                            <x-text-input wire:model="depositPeriodYear" id="dep_year" type="number" min="2020" max="2100" class="mt-1 block w-full font-mono" />
                        </div>
                    </div>
                @endif

                <div>
                    <x-input-label for="dep_amount" value="Nominal Setoran (Rp) *" />
                    <x-text-input wire:model="depositAmount" id="dep_amount" type="number" step="100" min="1" class="mt-1 block w-full font-mono tabular-nums" placeholder="100000" required />
                    <x-input-error :messages="$errors->get('depositAmount')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="dep_notes" value="Catatan (Opsional)" />
                    <x-text-input wire:model="depositNotes" id="dep_notes" type="text" class="mt-1 block w-full" placeholder="Contoh: Setoran tunai di loket" />
                </div>
            </div>

            <div class="px-6 py-3.5 bg-stone-50/80 border-t border-stone-200 flex items-center justify-end gap-2.5 shrink-0">
                <x-secondary-button wire:click="closeModals">Batal</x-secondary-button>
                <x-primary-button wire:loading.attr="disabled">Simpan Setoran</x-primary-button>
            </div>
        </form>
    </x-modal-dialog>

    <!-- Modal Tarik Simpanan Sukarela -->
    <x-modal-dialog name="showWithdrawModal" max-width="lg">
        <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between shrink-0 bg-white">
            <div>
                <h3 class="text-base font-semibold text-stone-900">Catat Penarikan Simpanan Sukarela</h3>
                <p class="text-xs text-stone-500 mt-0.5">Penarikan hanya diizinkan dari saldo sukarela dan tidak boleh melebihi saldo tersedia.</p>
            </div>
            <button type="button" wire:click="closeModals" class="p-1.5 rounded-md text-stone-400 hover:text-stone-700 hover:bg-stone-100">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form wire:submit="submitWithdraw" class="flex flex-col flex-1 min-h-0">
            <div class="p-6 space-y-4 overflow-y-auto flex-1">
                <div>
                    <x-input-label for="wd_member" value="Anggota Aktif *" />
                    <select
                        wire:model.live="withdrawMemberId"
                        id="wd_member"
                        required
                        class="mt-1 block w-full bg-white border-stone-300 text-stone-900 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm"
                    >
                        <option value="">-- Pilih Anggota --</option>
                        @foreach ($activeMembers as $m)
                            <option value="{{ $m->id }}">{{ $m->member_code }} — {{ $m->user?->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('withdrawMemberId')" class="mt-1" />
                </div>

                @if ($withdrawMemberId !== '')
                    <div class="rounded-md border border-emerald-200 bg-emerald-50/50 px-4 py-3 flex items-center justify-between text-sm">
                        <span class="text-stone-600">Saldo Sukarela Tersedia</span>
                        <span class="font-bold text-emerald-900 tabular-nums">
                            Rp {{ number_format($withdrawAvailableSukarela, 0, ',', '.') }}
                        </span>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="wd_amount" value="Nominal Penarikan (Rp) *" />
                        <x-text-input wire:model="withdrawAmount" id="wd_amount" type="number" step="100" min="1" class="mt-1 block w-full font-mono tabular-nums" placeholder="50000" required />
                        <x-input-error :messages="$errors->get('withdrawAmount')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="wd_date" value="Tanggal Penarikan *" />
                        <x-text-input wire:model="withdrawDate" id="wd_date" type="date" class="mt-1 block w-full" required />
                        <x-input-error :messages="$errors->get('withdrawDate')" class="mt-1" />
                    </div>
                </div>

                <div>
                    <x-input-label for="wd_notes" value="Catatan (Opsional)" />
                    <x-text-input wire:model="withdrawNotes" id="wd_notes" type="text" class="mt-1 block w-full" placeholder="Contoh: Penarikan tunai keperluan keluarga" />
                </div>
            </div>

            <div class="px-6 py-3.5 bg-stone-50/80 border-t border-stone-200 flex items-center justify-end gap-2.5 shrink-0">
                <x-secondary-button wire:click="closeModals">Batal</x-secondary-button>
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center justify-center px-4 py-2.5 rounded-md bg-rose-700 text-white text-sm font-semibold hover:bg-rose-800 active:scale-95 transition-all"
                >
                    Proses Penarikan
                </button>
            </div>
        </form>
    </x-modal-dialog>

    <!-- Modal Void Transaksi -->
    <x-modal-dialog name="showVoidModal" max-width="md">
        <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between shrink-0 bg-white">
            <h3 class="text-base font-semibold text-stone-900">Batalkan (Void) Transaksi Simpanan</h3>
            <button type="button" wire:click="closeModals" class="p-1.5 rounded-md text-stone-400 hover:text-stone-700 hover:bg-stone-100">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form wire:submit="confirmVoid" class="flex flex-col flex-1 min-h-0">
            <div class="p-6 space-y-4 overflow-y-auto flex-1">
                <div class="rounded-md border border-rose-200 bg-rose-50/60 p-3.5 text-sm text-rose-950">
                    {{ $voidSummaryText }}
                </div>
                <p class="text-xs text-stone-500 leading-relaxed">
                    Transaksi tidak dihapus permanen. Data akan ditandai <strong>VOID</strong>, entri buku kas terkait ikut dibatalkan, dan saldo berjalan anggota dihitung ulang otomatis.
                </p>

                <div>
                    <x-input-label for="void_reason" value="Alasan Pembatalan *" />
                    <textarea
                        wire:model="voidReason"
                        id="void_reason"
                        rows="2"
                        required
                        placeholder="Contoh: Salah nominal input saat setoran tunai"
                        class="mt-1 block w-full bg-white border-stone-300 text-stone-900 placeholder-stone-400 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm"
                    ></textarea>
                    <x-input-error :messages="$errors->get('voidReason')" class="mt-1" />
                </div>
            </div>

            <div class="px-6 py-3.5 bg-stone-50/80 border-t border-stone-200 flex items-center justify-end gap-2.5 shrink-0">
                <x-secondary-button wire:click="closeModals">Batal</x-secondary-button>
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center justify-center px-4 py-2.5 rounded-md bg-rose-700 text-white text-sm font-semibold hover:bg-rose-800 active:scale-95 transition-all"
                >
                    Ya, Void Transaksi
                </button>
            </div>
        </form>
    </x-modal-dialog>
</div>
