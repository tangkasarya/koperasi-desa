<div class="space-y-6">
    <!-- Header & Aksi Utama -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-4 border-b border-stone-200">
        <div>
            <h2 class="text-xl font-bold tracking-tight text-stone-900">Pinjaman &amp; Angsuran</h2>
            <p class="text-sm text-stone-500 mt-0.5">
                Kelola pengajuan bunga flat, persetujuan pencairan, jadwal angsuran, dan perhitungan denda keterlambatan otomatis.
            </p>
        </div>

        <button
            type="button"
            wire:click="openApplyModal"
            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-md bg-emerald-900 text-white text-sm font-semibold hover:bg-emerald-800 active:scale-95 transition-all shrink-0"
        >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Ajukan Pinjaman</span>
        </button>
    </div>

    <!-- Strip Ringkasan -->
    <div class="bg-white border border-stone-200 rounded-lg grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-stone-200">
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Menunggu Persetujuan</p>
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

    <!-- Tabel Pinjaman -->
    <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-stone-200 bg-stone-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="relative flex-1 max-w-md">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari kode pinjaman, nama anggota, atau keperluan..."
                    class="w-full bg-white border-stone-300 text-stone-900 placeholder-stone-400 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm pl-9 py-2"
                >
                <svg class="w-4 h-4 text-stone-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
            </div>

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
                Belum ada data pinjaman yang sesuai.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-stone-200 bg-stone-50/70 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <th class="px-5 py-2.5 text-left">Kode &amp; Tanggal</th>
                            <th class="px-3 py-2.5 text-left">Anggota</th>
                            <th class="px-3 py-2.5 text-right">Pokok Pinjaman</th>
                            <th class="px-3 py-2.5 text-right">Tenor / Bunga</th>
                            <th class="px-3 py-2.5 text-left">Status &amp; Progres</th>
                            <th class="px-5 py-2.5 text-right">Aksi</th>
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
                            <tr wire:key="loan-{{ $loan->id }}" class="hover:bg-stone-50/70 transition-colors">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <p class="font-mono text-xs font-semibold text-stone-900">{{ $loan->loan_code }}</p>
                                    <p class="font-mono text-[11px] text-stone-400 tabular-nums mt-0.5">{{ $loan->applied_at?->format('d/m/Y') }}</p>
                                </td>
                                <td class="px-3 py-3.5">
                                    <p class="font-semibold text-stone-900">{{ $loan->member?->user?->name ?? '-' }}</p>
                                    <p class="text-xs text-stone-500 truncate max-w-[200px]">{{ $loan->purpose ?: ($loan->member?->member_code ?? '-') }}</p>
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap text-right">
                                    <p class="font-semibold text-stone-900 tabular-nums">Rp {{ number_format((float) $loan->amount, 0, ',', '.') }}</p>
                                    <p class="text-[11px] text-stone-500 tabular-nums">Total: Rp {{ number_format((float) $loan->total_payable, 0, ',', '.') }}</p>
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap text-right tabular-nums">
                                    <p class="font-medium text-stone-800">{{ $loan->tenor_months }} bulan</p>
                                    <p class="text-[11px] text-stone-500">{{ number_format((float) $loan->interest_rate, 2, ',', '.') }}% flat</p>
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $statusMeta['text'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $statusMeta['dot'] }}"></span>
                                        {{ $statusMeta['label'] }}
                                    </span>
                                    @if (in_array($loan->status, ['active', 'paid_off'], true))
                                        <p class="font-mono text-[11px] text-stone-500 tabular-nums mt-0.5">
                                            {{ $loan->paid_installments_count }}/{{ $loan->tenor_months }} lunas
                                            @if ($loan->overdue_installments_count > 0)
                                                &middot; <span class="text-rose-700 font-semibold">{{ $loan->overdue_installments_count }} telat</span>
                                            @endif
                                        </p>
                                    @elseif ($loan->status === 'rejected' && $loan->rejection_reason)
                                        <p class="text-[11px] text-rose-600 truncate max-w-[170px]" title="{{ $loan->rejection_reason }}">{{ $loan->rejection_reason }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <!-- Detail & Jadwal (Biru) -->
                                        <button
                                            type="button"
                                            wire:click="openDetailModal({{ $loan->id }})"
                                            title="Detail & Jadwal Angsuran"
                                            aria-label="Detail Pinjaman"
                                            class="p-1.5 rounded-md border border-sky-200/80 bg-sky-50/70 text-sky-700 hover:bg-sky-100 active:scale-95 transition-all"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                            </svg>
                                        </button>

                                        @if ($loan->status === 'pending')
                                            <!-- Setujui & Cairkan (Hijau) -->
                                            <button
                                                type="button"
                                                wire:click="openApproveModal({{ $loan->id }})"
                                                title="Setujui & Cairkan Pinjaman"
                                                aria-label="Setujui Pinjaman"
                                                class="p-1.5 rounded-md border border-emerald-200/80 bg-emerald-50/70 text-emerald-800 hover:bg-emerald-100 active:scale-95 transition-all"
                                            >
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                </svg>
                                            </button>

                                            <!-- Tolak (Merah) -->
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

    <!-- Modal Ajukan Pinjaman -->
    <x-modal-dialog name="showApplyModal" max-width="xl">
        <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between shrink-0 bg-white">
            <div>
                <h3 class="text-base font-semibold text-stone-900">Pengajuan Pinjaman Anggota</h3>
                <p class="text-xs text-stone-500 mt-0.5">Sistem otomatis memeriksa plafon pinjaman dan memblokir pengajuan ganda.</p>
            </div>
            <button type="button" wire:click="closeModals" class="p-1.5 rounded-md text-stone-400 hover:text-stone-700 hover:bg-stone-100">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form wire:submit="submitApply" class="flex flex-col flex-1 min-h-0">
            <div class="p-6 space-y-4 overflow-y-auto flex-1">
                <div>
                    <x-input-label for="apply_member" value="Anggota Peminjam *" />
                    <select wire:model.live="applyMemberId" id="apply_member" required class="mt-1 block w-full bg-white border-stone-300 text-stone-900 rounded-md text-sm">
                        <option value="">-- Pilih Anggota Aktif --</option>
                        @foreach ($activeMembers as $m)
                            <option value="{{ $m->id }}">{{ $m->member_code }} — {{ $m->user?->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('applyMemberId')" class="mt-1" />
                </div>

                @if ($applyMemberId !== '')
                    <div class="rounded-md border border-emerald-200 bg-emerald-50/50 px-4 py-3 flex items-center justify-between text-sm">
                        <span class="text-stone-600">Batas Maksimal Plafon</span>
                        <span class="font-bold text-emerald-900 tabular-nums">
                            Rp {{ number_format($applyMemberMaxPlafon, 0, ',', '.') }}
                        </span>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-1">
                        <x-input-label for="apply_amount" value="Nominal (Rp) *" />
                        <x-text-input wire:model.live.debounce.300ms="applyAmount" id="apply_amount" type="number" step="10000" min="10000" class="mt-1 block w-full font-mono tabular-nums" placeholder="1000000" required />
                        <x-input-error :messages="$errors->get('applyAmount')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="apply_tenor" value="Tenor (Bulan) *" />
                        <x-text-input wire:model.live.debounce.200ms="applyTenor" id="apply_tenor" type="number" min="1" max="60" class="mt-1 block w-full font-mono tabular-nums" required />
                        <x-input-error :messages="$errors->get('applyTenor')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="apply_date" value="Tanggal Pengajuan *" />
                        <x-text-input wire:model="applyDate" id="apply_date" type="date" class="mt-1 block w-full" required />
                        <x-input-error :messages="$errors->get('applyDate')" class="mt-1" />
                    </div>
                </div>

                @if ($simulation)
                    <div class="border border-stone-200 rounded-md p-4 bg-stone-50/70 space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold uppercase tracking-wider text-stone-500">Simulasi Bunga Flat ({{ number_format($simulation['interest_rate'], 2, ',', '.') }}%/bln)</span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2 border-t border-stone-200">
                            <div>
                                <p class="text-stone-500">Pokok / Bln</p>
                                <p class="font-semibold text-stone-900 tabular-nums mt-0.5">Rp {{ number_format($simulation['monthly_principal'], 0, ',', '.') }}</p>
                            </div>
                            <div>
                                <p class="text-stone-500">Bunga / Bln</p>
                                <p class="font-semibold text-stone-900 tabular-nums mt-0.5">Rp {{ number_format($simulation['monthly_interest'], 0, ',', '.') }}</p>
                            </div>
                            <div>
                                <p class="text-stone-500">Cicilan / Bln</p>
                                <p class="font-bold text-emerald-900 tabular-nums mt-0.5">Rp {{ number_format($simulation['monthly_installment'], 0, ',', '.') }}</p>
                            </div>
                            <div>
                                <p class="text-stone-500">Total Bayar</p>
                                <p class="font-bold text-stone-950 tabular-nums mt-0.5">Rp {{ number_format($simulation['total_payable'], 0, ',', '.') }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                <div>
                    <x-input-label for="apply_purpose" value="Keperluan Pinjaman" />
                    <x-text-input wire:model="applyPurpose" id="apply_purpose" type="text" class="mt-1 block w-full" placeholder="Contoh: Modal usaha warung sembako" />
                </div>
            </div>

            <div class="px-6 py-3.5 bg-stone-50/80 border-t border-stone-200 flex items-center justify-end gap-2.5 shrink-0">
                <x-secondary-button wire:click="closeModals">Batal</x-secondary-button>
                <x-primary-button wire:loading.attr="disabled">Kirim Pengajuan</x-primary-button>
            </div>
        </form>
    </x-modal-dialog>

    <!-- Modal Detail & Jadwal Angsuran -->
    <x-modal-dialog name="showDetailModal" max-width="3xl">
        @if ($detailLoan)
            <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between shrink-0 bg-white">
                <div>
                    <p class="font-mono text-xs text-stone-500">{{ $detailLoan->loan_code }} &middot; {{ $detailLoan->member?->member_code }}</p>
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
                        <p class="text-stone-500">Pokok Pinjaman</p>
                        <p class="font-bold text-stone-900 tabular-nums mt-0.5">Rp {{ number_format((float) $detailLoan->amount, 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-stone-500">Tenor &amp; Bunga Flat</p>
                        <p class="font-semibold text-stone-900 tabular-nums mt-0.5">{{ $detailLoan->tenor_months }} bln ({{ number_format((float) $detailLoan->interest_rate, 2, ',', '.') }}%)</p>
                    </div>
                    <div>
                        <p class="text-stone-500">Total Kewajiban</p>
                        <p class="font-bold text-emerald-900 tabular-nums mt-0.5">Rp {{ number_format((float) $detailLoan->total_payable, 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-stone-500">Disetujui Oleh</p>
                        <p class="font-medium text-stone-900 mt-0.5">{{ $detailLoan->approver?->name ?? '-' }}</p>
                    </div>
                </div>

                @if ($detailLoan->installments->isEmpty())
                    <p class="text-sm text-stone-500 text-center py-6">
                        Jadwal angsuran akan dibuat otomatis setelah pinjaman disetujui dan dicairkan.
                    </p>
                @else
                    @php
                        $firstUnpaidId = $detailLoan->installments->firstWhere('status', '!=', 'paid')?->id;
                    @endphp
                    <div class="border border-stone-200 rounded-md overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs sm:text-sm">
                                <thead>
                                    <tr class="border-b border-stone-200 bg-stone-50 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                                        <th class="px-4 py-2.5 text-left">#</th>
                                        <th class="px-3 py-2.5 text-left">Jatuh Tempo</th>
                                        <th class="px-3 py-2.5 text-right">Pokok</th>
                                        <th class="px-3 py-2.5 text-right">Bunga</th>
                                        <th class="px-3 py-2.5 text-right">Denda</th>
                                        <th class="px-3 py-2.5 text-right">Dibayar</th>
                                        <th class="px-3 py-2.5 text-left">Status</th>
                                        <th class="px-4 py-2.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100">
                                    @foreach ($detailLoan->installments as $ins)
                                        <tr wire:key="ins-{{ $ins->id }}" class="hover:bg-stone-50/70">
                                            <td class="px-4 py-2.5 font-mono font-medium text-stone-700">{{ $ins->installment_number }}</td>
                                            <td class="px-3 py-2.5 font-mono text-xs text-stone-700 tabular-nums whitespace-nowrap">{{ $ins->due_date?->format('d/m/Y') }}</td>
                                            <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap">Rp {{ number_format((float) $ins->principal_amount, 0, ',', '.') }}</td>
                                            <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap">Rp {{ number_format((float) $ins->interest_amount, 0, ',', '.') }}</td>
                                            <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap {{ (float) $ins->penalty_amount > 0 ? 'text-rose-700 font-semibold' : 'text-stone-400' }}">
                                                Rp {{ number_format((float) $ins->penalty_amount, 0, ',', '.') }}
                                            </td>
                                            <td class="px-3 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap">
                                                {{ $ins->status === 'paid' ? 'Rp ' . number_format((float) $ins->total_paid, 0, ',', '.') : '-' }}
                                            </td>
                                            <td class="px-3 py-2.5 whitespace-nowrap">
                                                @if ($ins->status === 'paid')
                                                    <span class="text-xs font-medium text-emerald-800">Lunas</span>
                                                    <p class="font-mono text-[10px] text-stone-400">{{ $ins->paid_at?->format('d/m/Y') }}</p>
                                                @elseif ($ins->status === 'overdue')
                                                    <span class="text-xs font-semibold text-rose-700">Terlambat</span>
                                                @else
                                                    <span class="text-xs text-stone-500">Belum Bayar</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                                @if ($detailLoan->status === 'active' && $ins->id === $firstUnpaidId)
                                                    <button
                                                        type="button"
                                                        wire:click="openPayModal({{ $ins->id }})"
                                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-emerald-900 text-white text-xs font-semibold hover:bg-emerald-800 active:scale-95 transition-all"
                                                    >
                                                        Bayar
                                                    </button>
                                                @elseif ($ins->status !== 'paid')
                                                    <span class="text-[11px] text-stone-400">Menunggu urutan</span>
                                                @else
                                                    <span class="text-[11px] text-stone-400">&mdash;</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>

            <div class="px-6 py-3.5 bg-stone-50/80 border-t border-stone-200 flex justify-end shrink-0">
                <x-secondary-button wire:click="closeModals">Tutup</x-secondary-button>
            </div>
        @endif
    </x-modal-dialog>

    <!-- Modal Setujui & Cairkan -->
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
                <p class="text-xs text-stone-500 leading-relaxed">
                    Menyetujui pengajuan akan langsung mengaktifkan pinjaman, membuat jadwal angsuran otomatis, dan mencatat kas keluar pencairan di Buku Kas.
                </p>
                <div>
                    <x-input-label for="disbursement_date" value="Tanggal Pencairan *" />
                    <x-text-input wire:model="disbursementDate" id="disbursement_date" type="date" class="mt-1 block w-full" required />
                    <x-input-error :messages="$errors->get('disbursementDate')" class="mt-1" />
                </div>
            </div>

            <div class="px-6 py-3.5 bg-stone-50/80 border-t border-stone-200 flex items-center justify-end gap-2.5 shrink-0">
                <x-secondary-button wire:click="closeModals">Batal</x-secondary-button>
                <x-primary-button wire:loading.attr="disabled">Ya, Setujui &amp; Cairkan</x-primary-button>
            </div>
        </form>
    </x-modal-dialog>

    <!-- Modal Tolak Pengajuan -->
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
                    <x-input-label for="reject_reason" value="Alasan Penolakan *" />
                    <textarea wire:model="rejectionReason" id="reject_reason" rows="2" required placeholder="Contoh: Kapasitas angsuran belum mencukupi" class="mt-1 block w-full bg-white border-stone-300 text-stone-900 rounded-md text-sm"></textarea>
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

    <!-- Modal Bayar Angsuran (dengan Pratinjau Denda Harian Otomatis) -->
    <x-modal-dialog name="showPayModal" max-width="md">
        <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between shrink-0 bg-white">
            <div>
                <h3 class="text-base font-semibold text-stone-900">Catat Pembayaran Angsuran</h3>
                <p class="text-xs text-stone-500 mt-0.5">{{ $payInstallmentLabel }}</p>
            </div>
            <button type="button" wire:click="$set('showPayModal', false)" class="p-1.5 rounded-md text-stone-400 hover:text-stone-700 hover:bg-stone-100">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form wire:submit="confirmPayInstallment" class="flex flex-col flex-1 min-h-0">
            <div class="p-6 space-y-4 overflow-y-auto flex-1">
                <div>
                    <x-input-label for="pay_date" value="Tanggal Pembayaran *" />
                    <x-text-input wire:model.live="paymentDate" id="pay_date" type="date" class="mt-1 block w-full" required />
                    <x-input-error :messages="$errors->get('paymentDate')" class="mt-1" />
                </div>

                @if ($penaltyPreview)
                    <dl class="border border-stone-200 rounded-md p-4 bg-stone-50/70 divide-y divide-stone-200 text-sm">
                        <div class="py-2 flex justify-between">
                            <dt class="text-stone-600">Tagihan Pokok + Bunga</dt>
                            <dd class="font-medium text-stone-900 tabular-nums">Rp {{ number_format($penaltyPreview['base_amount'], 0, ',', '.') }}</dd>
                        </div>
                        <div class="py-2 flex justify-between">
                            <dt class="text-stone-600">
                                Denda ({{ $penaltyPreview['late_days'] }} hari &times; {{ $penaltyPreview['daily_penalty_rate'] }}%)
                            </dt>
                            <dd class="font-semibold tabular-nums {{ $penaltyPreview['penalty_amount'] > 0 ? 'text-rose-700' : 'text-stone-600' }}">
                                Rp {{ number_format($penaltyPreview['penalty_amount'], 0, ',', '.') }}
                            </dd>
                        </div>
                        <div class="pt-2.5 flex justify-between text-base">
                            <dt class="font-semibold text-stone-900">Total Diterima</dt>
                            <dd class="font-bold text-emerald-900 tabular-nums">Rp {{ number_format($penaltyPreview['total_payable'], 0, ',', '.') }}</dd>
                        </div>
                    </dl>
                @endif
            </div>

            <div class="px-6 py-3.5 bg-stone-50/80 border-t border-stone-200 flex items-center justify-end gap-2.5 shrink-0">
                <x-secondary-button wire:click="$set('showPayModal', false)">Batal</x-secondary-button>
                <x-primary-button wire:loading.attr="disabled">Konfirmasi Pembayaran</x-primary-button>
            </div>
        </form>
    </x-modal-dialog>
</div>
