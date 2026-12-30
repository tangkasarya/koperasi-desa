<div class="space-y-6">
    <div class="pb-4 border-b border-stone-200">
        <h2 class="text-xl font-bold tracking-tight text-stone-900">Persetujuan &amp; Pengawasan Pinjaman</h2>
        <p class="text-sm text-stone-500 mt-0.5">
            Tinjau pengajuan pinjaman anggota, berikan keputusan setujui/tolak, dan pantau progres pelunasan angsuran.
        </p>
    </div>

    <div class="bg-white border border-stone-200 rounded-lg grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-stone-200">
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Perlu Keputusan</p>
            <p class="mt-1.5 text-2xl font-bold text-amber-800 tabular-nums">{{ $summary['pending'] }}</p>
        </div>
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Pinjaman Aktif</p>
            <p class="mt-1.5 text-2xl font-bold text-emerald-900 tabular-nums">{{ $summary['active'] }}</p>
        </div>
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Sisa Pokok Piutang</p>
            <p class="mt-1.5 text-xl font-bold text-stone-950 tabular-nums">
                Rp {{ number_format($summary['outstanding_principal'], 0, ',', '.') }}
            </p>
        </div>
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Lunas / Ditolak</p>
            <p class="mt-1.5 text-xl font-bold text-stone-800 tabular-nums">
                {{ $summary['paid_off'] }} <span class="text-xs font-normal text-stone-400">/ {{ $summary['rejected'] }}</span>
            </p>
        </div>
    </div>

    <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-stone-200 bg-stone-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari kode pinjaman, nama anggota, atau keperluan..."
                class="flex-1 max-w-md bg-white border-stone-300 text-stone-900 placeholder-stone-400 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm py-2"
            >
            <select wire:model.live="statusFilter" class="bg-white border-stone-300 text-stone-700 rounded-md text-sm py-2">
                <option value="">Semua Status</option>
                <option value="pending">Menunggu Persetujuan</option>
                <option value="active">Aktif</option>
                <option value="paid_off">Lunas</option>
                <option value="rejected">Ditolak</option>
            </select>
        </div>

        @if ($loans->isEmpty())
            <div class="px-5 py-12 text-center text-sm text-stone-500">
                Tidak ada data pinjaman yang sesuai.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-stone-200 bg-stone-50/70 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <th class="px-5 py-2.5 text-left">Kode &amp; Tanggal</th>
                            <th class="px-3 py-2.5 text-left">Anggota</th>
                            <th class="px-3 py-2.5 text-right">Nominal</th>
                            <th class="px-3 py-2.5 text-right">Tenor</th>
                            <th class="px-3 py-2.5 text-left">Status</th>
                            <th class="px-5 py-2.5 text-right">Keputusan / Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($loans as $loan)
                            @php
                                $statusMeta = match ($loan->status) {
                                    'pending' => ['label' => 'Menunggu', 'dot' => 'bg-amber-600', 'text' => 'text-amber-800'],
                                    'active' => ['label' => 'Aktif', 'dot' => 'bg-emerald-700', 'text' => 'text-emerald-800'],
                                    'paid_off' => ['label' => 'Lunas', 'dot' => 'bg-sky-700', 'text' => 'text-sky-800'],
                                    'rejected' => ['label' => 'Ditolak', 'dot' => 'bg-rose-600', 'text' => 'text-rose-700'],
                                    default => ['label' => ucfirst($loan->status), 'dot' => 'bg-stone-400', 'text' => 'text-stone-600'],
                                };
                            @endphp
                            <tr wire:key="ketua-loan-{{ $loan->id }}" class="hover:bg-stone-50/70">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <p class="font-mono text-xs font-semibold text-stone-900">{{ $loan->loan_code }}</p>
                                    <p class="font-mono text-[11px] text-stone-400 tabular-nums">{{ $loan->applied_at?->format('d/m/Y') }}</p>
                                </td>
                                <td class="px-3 py-3.5">
                                    <p class="font-semibold text-stone-900">{{ $loan->member?->user?->name ?? '-' }}</p>
                                    <p class="text-xs text-stone-500 truncate max-w-[220px]">{{ $loan->purpose ?: '-' }}</p>
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap text-right font-semibold text-stone-900 tabular-nums">
                                    Rp {{ number_format((float) $loan->amount, 0, ',', '.') }}
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap text-right text-stone-700 tabular-nums">
                                    {{ $loan->tenor_months }} bln
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $statusMeta['text'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $statusMeta['dot'] }}"></span>
                                        {{ $statusMeta['label'] }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="openDetailModal({{ $loan->id }})"
                                            title="Lihat Detail & Jadwal"
                                            aria-label="Lihat Detail"
                                            class="p-1.5 rounded-md border border-sky-200/80 bg-sky-50/70 text-sky-700 hover:bg-sky-100 active:scale-95 transition-all"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                            </svg>
                                        </button>

                                        @if ($loan->status === 'pending')
                                            <button
                                                type="button"
                                                wire:click="openApproveModal({{ $loan->id }})"
                                                title="Setujui & Cairkan"
                                                aria-label="Setujui Pinjaman"
                                                class="p-1.5 rounded-md border border-emerald-200/80 bg-emerald-50/70 text-emerald-800 hover:bg-emerald-100 active:scale-95 transition-all"
                                            >
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                </svg>
                                            </button>

                                            <button
                                                type="button"
                                                wire:click="openRejectModal({{ $loan->id }})"
                                                title="Tolak Pengajuan"
                                                aria-label="Tolak Pengajuan"
                                                class="p-1.5 rounded-md border border-rose-200/80 bg-rose-50/70 text-rose-700 hover:bg-rose-100 active:scale-95 transition-all"
                                            >
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($loans->hasPages())
                <div class="px-5 py-3.5 border-t border-stone-200 bg-stone-50/40">
                    {{ $loans->links() }}
                </div>
            @endif
        @endif
    </div>

    <!-- Modal Detail Read-Only Ketua -->
    <x-modal-dialog name="showDetailModal" max-width="3xl">
        @if ($detailLoan)
            <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between shrink-0 bg-white">
                <div>
                    <p class="font-mono text-xs text-stone-500">{{ $detailLoan->loan_code }}</p>
                    <h3 class="text-base font-semibold text-stone-900">{{ $detailLoan->member?->user?->name ?? '-' }}</h3>
                </div>
                <button type="button" wire:click="closeModals" class="p-1.5 rounded-md text-stone-400 hover:text-stone-700 hover:bg-stone-100">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-6 space-y-5 overflow-y-auto flex-1">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs border border-stone-200 rounded-md p-4 bg-stone-50/70">
                    <div>
                        <p class="text-stone-500">Pokok</p>
                        <p class="font-bold text-stone-900 tabular-nums mt-0.5">Rp {{ number_format((float) $detailLoan->amount, 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-stone-500">Bunga Flat</p>
                        <p class="font-semibold text-stone-900 tabular-nums mt-0.5">{{ number_format((float) $detailLoan->interest_rate, 2, ',', '.') }}% / bln</p>
                    </div>
                    <div>
                        <p class="text-stone-500">Cicilan / Bln</p>
                        <p class="font-bold text-emerald-900 tabular-nums mt-0.5">Rp {{ number_format((float) $detailLoan->monthly_principal + (float) $detailLoan->monthly_interest, 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-stone-500">Total Kewajiban</p>
                        <p class="font-bold text-stone-950 tabular-nums mt-0.5">Rp {{ number_format((float) $detailLoan->total_payable, 0, ',', '.') }}</p>
                    </div>
                </div>

                @if ($detailLoan->installments->isEmpty())
                    <p class="text-sm text-stone-500 text-center py-6">Jadwal angsuran belum dibuat (pinjaman belum dicairkan).</p>
                @else
                    <div class="border border-stone-200 rounded-md overflow-x-auto">
                        <table class="w-full text-xs sm:text-sm">
                            <thead>
                                <tr class="border-b border-stone-200 bg-stone-50 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                                    <th class="px-4 py-2.5 text-left">#</th>
                                    <th class="px-3 py-2.5 text-left">Jatuh Tempo</th>
                                    <th class="px-3 py-2.5 text-right">Pokok</th>
                                    <th class="px-3 py-2.5 text-right">Bunga</th>
                                    <th class="px-3 py-2.5 text-right">Denda</th>
                                    <th class="px-4 py-2.5 text-left">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @foreach ($detailLoan->installments as $ins)
                                    <tr>
                                        <td class="px-4 py-2.5 font-mono">{{ $ins->installment_number }}</td>
                                        <td class="px-3 py-2.5 font-mono text-xs tabular-nums">{{ $ins->due_date?->format('d/m/Y') }}</td>
                                        <td class="px-3 py-2.5 text-right tabular-nums">Rp {{ number_format((float) $ins->principal_amount, 0, ',', '.') }}</td>
                                        <td class="px-3 py-2.5 text-right tabular-nums">Rp {{ number_format((float) $ins->interest_amount, 0, ',', '.') }}</td>
                                        <td class="px-3 py-2.5 text-right tabular-nums">Rp {{ number_format((float) $ins->penalty_amount, 0, ',', '.') }}</td>
                                        <td class="px-4 py-2.5">
                                            @if ($ins->status === 'paid')
                                                <span class="text-xs font-medium text-emerald-800">Lunas ({{ $ins->paid_at?->format('d/m/Y') }})</span>
                                            @elseif ($ins->status === 'overdue')
                                                <span class="text-xs font-semibold text-rose-700">Terlambat</span>
                                            @else
                                                <span class="text-xs text-stone-500">Belum Bayar</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="px-6 py-3.5 bg-stone-50/80 border-t border-stone-200 flex justify-end shrink-0">
                <x-secondary-button wire:click="closeModals">Tutup</x-secondary-button>
            </div>
        @endif
    </x-modal-dialog>

    <!-- Modal Setujui -->
    <x-modal-dialog name="showApproveModal" max-width="md">
        <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between shrink-0 bg-white">
            <h3 class="text-base font-semibold text-stone-900">Setujui &amp; Cairkan Pinjaman</h3>
            <button type="button" wire:click="closeModals" class="p-1.5 rounded-md text-stone-400 hover:text-stone-700 hover:bg-stone-100">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form wire:submit="confirmApprove" class="flex flex-col flex-1 min-h-0">
            <div class="p-6 space-y-4 overflow-y-auto flex-1">
                <div class="rounded-md border border-emerald-200 bg-emerald-50/60 p-3.5 text-sm text-emerald-950 font-medium">
                    {{ $approveLoanSummary }}
                </div>
                <div>
                    <x-input-label for="ketua_disbursement_date" value="Tanggal Pencairan *" />
                    <x-text-input wire:model="disbursementDate" id="ketua_disbursement_date" type="date" class="mt-1 block w-full" required />
                    <x-input-error :messages="$errors->get('disbursementDate')" class="mt-1" />
                </div>
            </div>
            <div class="px-6 py-3.5 bg-stone-50/80 border-t border-stone-200 flex items-center justify-end gap-2.5 shrink-0">
                <x-secondary-button wire:click="closeModals">Batal</x-secondary-button>
                <x-primary-button wire:loading.attr="disabled">Ya, Setujui &amp; Cairkan</x-primary-button>
            </div>
        </form>
    </x-modal-dialog>

    <!-- Modal Tolak -->
    <x-modal-dialog name="showRejectModal" max-width="md">
        <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between shrink-0 bg-white">
            <h3 class="text-base font-semibold text-stone-900">Tolak Pengajuan Pinjaman</h3>
            <button type="button" wire:click="closeModals" class="p-1.5 rounded-md text-stone-400 hover:text-stone-700 hover:bg-stone-100">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form wire:submit="confirmReject" class="flex flex-col flex-1 min-h-0">
            <div class="p-6 space-y-4 overflow-y-auto flex-1">
                <div class="rounded-md border border-rose-200 bg-rose-50/60 p-3.5 text-sm text-rose-950 font-medium">
                    {{ $rejectLoanSummary }}
                </div>
                <div>
                    <x-input-label for="ketua_reject_reason" value="Alasan Penolakan *" />
                    <textarea wire:model="rejectionReason" id="ketua_reject_reason" rows="2" required class="mt-1 block w-full bg-white border-stone-300 text-stone-900 rounded-md text-sm"></textarea>
                    <x-input-error :messages="$errors->get('rejectionReason')" class="mt-1" />
                </div>
            </div>
            <div class="px-6 py-3.5 bg-stone-50/80 border-t border-stone-200 flex items-center justify-end gap-2.5 shrink-0">
                <x-secondary-button wire:click="closeModals">Batal</x-secondary-button>
                <button type="submit" wire:loading.attr="disabled" class="inline-flex items-center justify-center px-4 py-2.5 rounded-md bg-rose-700 text-white text-sm font-semibold hover:bg-rose-800 active:scale-95 transition-all">
                    Tolak Pengajuan
                </button>
            </div>
        </form>
    </x-modal-dialog>
</div>
