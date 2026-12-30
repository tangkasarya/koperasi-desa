<div class="space-y-6">
    @if (! $member)
        <div class="bg-white border border-amber-300 border-l-4 border-l-amber-600 rounded-r-lg p-6">
            <h2 class="text-base font-semibold text-stone-900">Profil Keanggotaan Belum Terhubung</h2>
            <p class="text-sm mt-1 text-stone-600">Hubungi Admin Bendahara untuk menghubungkan akun Anda dengan data anggota.</p>
        </div>
    @else
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-4 border-b border-stone-200">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-stone-900">Pinjaman &amp; Angsuran Saya</h2>
                <p class="text-sm text-stone-500 mt-0.5">
                    Batas maksimal plafon Anda saat ini: <span class="font-semibold text-emerald-900 tabular-nums">Rp {{ number_format($maxPlafon, 0, ',', '.') }}</span>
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

        <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
            <div class="px-5 py-3.5 border-b border-stone-200 bg-stone-50/50">
                <h3 class="text-sm font-semibold text-stone-900">Riwayat Pinjaman Anda</h3>
            </div>

            @if ($loans->isEmpty())
                <div class="px-5 py-12 text-center text-sm text-stone-500">
                    Anda belum pernah mengajukan pinjaman. Klik "Ajukan Pinjaman" untuk simulasi dan pengajuan.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-stone-200 bg-stone-50/70 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                                <th class="px-5 py-2.5 text-left">Kode &amp; Tanggal</th>
                                <th class="px-3 py-2.5 text-left">Keperluan</th>
                                <th class="px-3 py-2.5 text-right">Pokok</th>
                                <th class="px-3 py-2.5 text-right">Total Kewajiban</th>
                                <th class="px-3 py-2.5 text-left">Status</th>
                                <th class="px-5 py-2.5 text-right">Jadwal</th>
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
                                <tr class="hover:bg-stone-50/70">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <p class="font-mono text-xs font-semibold text-stone-900">{{ $loan->loan_code }}</p>
                                        <p class="font-mono text-[11px] text-stone-400 tabular-nums">{{ $loan->applied_at?->format('d/m/Y') }}</p>
                                    </td>
                                    <td class="px-3 py-3.5 text-stone-700">
                                        <p class="truncate max-w-[220px]">{{ $loan->purpose ?: '-' }}</p>
                                        <p class="text-xs text-stone-500">{{ $loan->tenor_months }} bulan &middot; {{ number_format((float) $loan->interest_rate, 2, ',', '.') }}% flat</p>
                                    </td>
                                    <td class="px-3 py-3.5 whitespace-nowrap text-right font-semibold text-stone-900 tabular-nums">
                                        Rp {{ number_format((float) $loan->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-3 py-3.5 whitespace-nowrap text-right text-stone-700 tabular-nums">
                                        Rp {{ number_format((float) $loan->total_payable, 0, ',', '.') }}
                                    </td>
                                    <td class="px-3 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $statusMeta['text'] }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $statusMeta['dot'] }}"></span>
                                            {{ $statusMeta['label'] }}
                                        </span>
                                        @if ($loan->status === 'rejected' && $loan->rejection_reason)
                                            <p class="text-[11px] text-rose-600 mt-0.5">{{ $loan->rejection_reason }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                        <button
                                            type="button"
                                            wire:click="openDetailModal({{ $loan->id }})"
                                            title="Lihat Jadwal Angsuran"
                                            aria-label="Lihat Jadwal Angsuran"
                                            class="p-1.5 rounded-md border border-sky-200/80 bg-sky-50/70 text-sky-700 hover:bg-sky-100 active:scale-95 transition-all"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                            </svg>
                                        </button>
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

        <!-- Modal Ajukan Pinjaman Pribadi -->
        <x-modal-dialog name="showApplyModal" max-width="lg">
            <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between shrink-0 bg-white">
                <div>
                    <h3 class="text-base font-semibold text-stone-900">Ajukan Pinjaman Baru</h3>
                    <p class="text-xs text-stone-500 mt-0.5">Maksimal plafon Anda: Rp {{ number_format($maxPlafon, 0, ',', '.') }}</p>
                </div>
                <button type="button" wire:click="closeModals" class="p-1.5 rounded-md text-stone-400 hover:text-stone-700 hover:bg-stone-100">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form wire:submit="submitApply" class="flex flex-col flex-1 min-h-0">
                <div class="p-6 space-y-4 overflow-y-auto flex-1">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="ang_amount" value="Nominal Pinjaman (Rp) *" />
                            <x-text-input wire:model.live.debounce.300ms="applyAmount" id="ang_amount" type="number" step="10000" min="10000" class="mt-1 block w-full font-mono tabular-nums" placeholder="500000" required />
                            <x-input-error :messages="$errors->get('applyAmount')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="ang_tenor" value="Tenor (Bulan) *" />
                            <x-text-input wire:model.live.debounce.200ms="applyTenor" id="ang_tenor" type="number" min="1" max="60" class="mt-1 block w-full font-mono tabular-nums" required />
                            <x-input-error :messages="$errors->get('applyTenor')" class="mt-1" />
                        </div>
                    </div>

                    @if ($simulation)
                        <div class="border border-stone-200 rounded-md p-4 bg-stone-50/70 space-y-2 text-xs">
                            <p class="font-semibold uppercase tracking-wider text-stone-500">
                                Estimasi Cicilan (Bunga Flat {{ number_format($simulation['interest_rate'], 2, ',', '.') }}%/bln)
                            </p>
                            <div class="grid grid-cols-2 gap-3 pt-2 border-t border-stone-200">
                                <div>
                                    <p class="text-stone-500">Cicilan per Bulan</p>
                                    <p class="text-sm font-bold text-emerald-900 tabular-nums mt-0.5">
                                        Rp {{ number_format($simulation['monthly_installment'], 0, ',', '.') }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-stone-500">Total Pengembalian</p>
                                    <p class="text-sm font-bold text-stone-950 tabular-nums mt-0.5">
                                        Rp {{ number_format($simulation['total_payable'], 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div>
                        <x-input-label for="ang_purpose" value="Keperluan Pinjaman *" />
                        <textarea wire:model="applyPurpose" id="ang_purpose" rows="2" required placeholder="Jelaskan tujuan penggunaan pinjaman Anda..." class="mt-1 block w-full bg-white border-stone-300 text-stone-900 rounded-md text-sm"></textarea>
                        <x-input-error :messages="$errors->get('applyPurpose')" class="mt-1" />
                    </div>
                </div>

                <div class="px-6 py-3.5 bg-stone-50/80 border-t border-stone-200 flex items-center justify-end gap-2.5 shrink-0">
                    <x-secondary-button wire:click="closeModals">Batal</x-secondary-button>
                    <x-primary-button wire:loading.attr="disabled">Kirim Pengajuan</x-primary-button>
                </div>
            </form>
        </x-modal-dialog>

        <!-- Modal Detail Jadwal Angsuran Pribadi -->
        <x-modal-dialog name="showDetailModal" max-width="2xl">
            @if ($detailLoan)
                <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between shrink-0 bg-white">
                    <div>
                        <p class="font-mono text-xs text-stone-500">{{ $detailLoan->loan_code }}</p>
                        <h3 class="text-base font-semibold text-stone-900">Jadwal &amp; Riwayat Angsuran</h3>
                    </div>
                    <button type="button" wire:click="closeModals" class="p-1.5 rounded-md text-stone-400 hover:text-stone-700 hover:bg-stone-100">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-6 space-y-4 overflow-y-auto flex-1">
                    @if ($detailLoan->installments->isEmpty())
                        <p class="text-sm text-stone-500 text-center py-6">
                            Jadwal angsuran akan tampil setelah pengajuan Anda disetujui oleh pengurus.
                        </p>
                    @else
                        <div class="border border-stone-200 rounded-md overflow-x-auto">
                            <table class="w-full text-xs sm:text-sm">
                                <thead>
                                    <tr class="border-b border-stone-200 bg-stone-50 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                                        <th class="px-4 py-2.5 text-left">#</th>
                                        <th class="px-3 py-2.5 text-left">Jatuh Tempo</th>
                                        <th class="px-3 py-2.5 text-right">Pokok + Bunga</th>
                                        <th class="px-3 py-2.5 text-right">Denda</th>
                                        <th class="px-4 py-2.5 text-left">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100">
                                    @foreach ($detailLoan->installments as $ins)
                                        <tr>
                                            <td class="px-4 py-2.5 font-mono">{{ $ins->installment_number }}</td>
                                            <td class="px-3 py-2.5 font-mono text-xs tabular-nums">{{ $ins->due_date?->format('d/m/Y') }}</td>
                                            <td class="px-3 py-2.5 text-right font-medium tabular-nums">
                                                Rp {{ number_format((float) $ins->principal_amount + (float) $ins->interest_amount, 0, ',', '.') }}
                                            </td>
                                            <td class="px-3 py-2.5 text-right tabular-nums {{ (float) $ins->penalty_amount > 0 ? 'text-rose-700 font-semibold' : 'text-stone-400' }}">
                                                Rp {{ number_format((float) $ins->penalty_amount, 0, ',', '.') }}
                                            </td>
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
    @endif
</div>
