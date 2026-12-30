<div class="space-y-6">
    <!-- Header Halaman & Aksi Utama -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-4 border-b border-stone-200">
        <div>
            <h2 class="text-xl font-bold tracking-tight text-stone-900">Master Data Anggota</h2>
            <p class="text-sm text-stone-500 mt-0.5">
                Pendaftaran anggota baru otomatis membuat akun login dengan hak akses Anggota.
            </p>
        </div>

        <button
            type="button"
            wire:click="openCreateModal"
            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-md bg-emerald-900 text-white text-sm font-semibold hover:bg-emerald-800 transition-colors shrink-0"
        >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Tambah Anggota</span>
        </button>
    </div>

    <!-- Strip Ringkasan Keanggotaan -->
    <div class="bg-white border border-stone-200 rounded-lg grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-stone-200">
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Terdaftar</p>
            <p class="mt-1.5 text-2xl font-bold text-stone-950 tabular-nums">{{ $summary['total'] }}</p>
        </div>
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Anggota Aktif</p>
            <p class="mt-1.5 text-2xl font-bold text-emerald-900 tabular-nums">{{ $summary['active'] }}</p>
        </div>
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Nonaktif</p>
            <p class="mt-1.5 text-2xl font-bold text-amber-800 tabular-nums">{{ $summary['inactive'] }}</p>
        </div>
        <div class="p-4 sm:p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Mengundurkan Diri</p>
            <p class="mt-1.5 text-2xl font-bold text-stone-600 tabular-nums">{{ $summary['resigned'] }}</p>
        </div>
    </div>

    <!-- Tabel Buku Induk Anggota -->
    <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
        <!-- Toolbar Pencarian & Filter -->
        <div class="px-5 py-3.5 border-b border-stone-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-stone-50/50">
            <div class="relative flex-1 max-w-md">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama, kode anggota, NIK, atau email..."
                    class="w-full bg-white border-stone-300 text-stone-900 placeholder-stone-400 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm pl-9 py-2"
                >
                <svg class="w-4 h-4 text-stone-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
            </div>

            <div class="flex items-center gap-2">
                <select
                    wire:model.live="statusFilter"
                    class="bg-white border-stone-300 text-stone-700 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm py-2 pr-8"
                >
                    <option value="">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                    <option value="resigned">Mengundurkan Diri</option>
                </select>
            </div>
        </div>

        @if ($members->isEmpty())
            <div class="px-5 py-12 text-center">
                <p class="text-sm font-medium text-stone-700">Tidak ada data anggota yang sesuai.</p>
                <p class="text-xs text-stone-500 mt-1">
                    @if ($search !== '' || $statusFilter !== '')
                        Ubah kata kunci pencarian atau reset filter status.
                    @else
                        Klik tombol "Tambah Anggota" untuk mendaftarkan anggota pertama.
                    @endif
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-stone-200 bg-stone-50/70 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <th class="px-5 py-2.5 text-left">Kode &amp; Bergabung</th>
                            <th class="px-3 py-2.5 text-left">Anggota</th>
                            <th class="px-3 py-2.5 text-left">NIK / Telepon</th>
                            <th class="px-3 py-2.5 text-left">KTP</th>
                            <th class="px-3 py-2.5 text-left">Status &amp; Akses</th>
                            <th class="px-5 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($members as $member)
                            @php
                                $isLoginActive = (bool) ($member->user?->is_active ?? false);
                                $statusMeta = match ($member->status) {
                                    'active' => ['label' => 'Aktif', 'dot' => 'bg-emerald-700', 'text' => 'text-emerald-800'],
                                    'inactive' => ['label' => 'Nonaktif', 'dot' => 'bg-amber-600', 'text' => 'text-amber-800'],
                                    'resigned' => ['label' => 'Keluar', 'dot' => 'bg-stone-400', 'text' => 'text-stone-600'],
                                    default => ['label' => $member->status, 'dot' => 'bg-stone-400', 'text' => 'text-stone-600'],
                                };
                            @endphp
                            <tr wire:key="member-{{ $member->id }}" class="hover:bg-stone-50/70 transition-colors">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <p class="font-mono text-xs font-semibold text-stone-900">{{ $member->member_code }}</p>
                                    <p class="font-mono text-[11px] text-stone-400 tabular-nums mt-0.5">
                                        {{ $member->join_date?->format('d/m/Y') }}
                                    </p>
                                </td>
                                <td class="px-3 py-3.5">
                                    <p class="font-semibold text-stone-900">{{ $member->user?->name ?? '-' }}</p>
                                    <p class="text-xs text-stone-500">{{ $member->user?->email ?? '-' }}</p>
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    <p class="font-mono text-xs text-stone-800 tabular-nums">{{ $member->nik }}</p>
                                    <p class="text-xs text-stone-500 tabular-nums mt-0.5">{{ $member->phone ?: '-' }}</p>
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap text-xs">
                                    @if ($member->ktp_photo)
                                        <button
                                            type="button"
                                            wire:click="openDetailModal({{ $member->id }})"
                                            class="text-emerald-800 hover:text-emerald-950 font-medium underline underline-offset-2"
                                        >
                                            Lihat KTP
                                        </button>
                                    @else
                                        <span class="text-stone-400">Belum diunggah</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $statusMeta['text'] }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $statusMeta['dot'] }}"></span>
                                            {{ $statusMeta['label'] }}
                                        </span>

                                        @if ($member->status !== 'resigned')
                                            <button
                                                type="button"
                                                wire:click="toggleActive({{ $member->id }})"
                                                wire:loading.attr="disabled"
                                                title="{{ $isLoginActive ? 'Nonaktifkan akses login' : 'Aktifkan akses login' }}"
                                                class="text-[11px] font-medium px-2 py-0.5 rounded border transition-colors {{ $isLoginActive ? 'border-stone-300 text-stone-600 hover:border-amber-400 hover:text-amber-800' : 'border-emerald-300 text-emerald-800 hover:bg-emerald-50' }}"
                                            >
                                                {{ $isLoginActive ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <!-- Heroicons v2 Outline: eye (Detail = Biru) -->
                                        <button
                                            type="button"
                                            wire:click="openDetailModal({{ $member->id }})"
                                            title="Detail Anggota"
                                            aria-label="Detail Anggota"
                                            class="p-1.5 rounded-md border border-sky-200/80 bg-sky-50/70 text-sky-700 hover:bg-sky-100 hover:border-sky-300 active:scale-95 transition-all duration-150"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                            </svg>
                                        </button>

                                        <!-- Heroicons v2 Outline: pencil-square (Edit = Kuning/Amber) -->
                                        <button
                                            type="button"
                                            wire:click="openEditModal({{ $member->id }})"
                                            title="Edit Anggota"
                                            aria-label="Edit Anggota"
                                            class="p-1.5 rounded-md border border-amber-200/80 bg-amber-50/70 text-amber-700 hover:bg-amber-100 hover:border-amber-300 active:scale-95 transition-all duration-150"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                            </svg>
                                        </button>

                                        <!-- Heroicons v2 Outline: archive-box (Arsipkan = Merah) -->
                                        <button
                                            type="button"
                                            wire:click="openArchiveModal({{ $member->id }})"
                                            title="Arsipkan Anggota"
                                            aria-label="Arsipkan Anggota"
                                            class="p-1.5 rounded-md border border-rose-200/80 bg-rose-50/70 text-rose-700 hover:bg-rose-100 hover:border-rose-300 active:scale-95 transition-all duration-150"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0-3-3m3 3 3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($members->hasPages())
                <div class="px-5 py-3.5 border-t border-stone-200 bg-stone-50/40">
                    {{ $members->links() }}
                </div>
            @endif
        @endif
    </div>

    <!-- Modal Tambah / Edit Anggota (Header & Footer Sticky, Body Scrollable) -->
    <x-modal-dialog name="showFormModal" max-width="2xl">
        <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between shrink-0 bg-white">
            <div>
                <h3 class="text-base font-semibold text-stone-900">
                    {{ $editingMemberId ? 'Edit Data Anggota' : 'Tambah Anggota Baru' }}
                </h3>
                <p class="text-xs text-stone-500 mt-0.5">
                    {{ $editingMemberId ? 'Perbarui profil anggota dan informasi akun loginnya.' : 'Kode anggota (KOP-YYYY-XXXX) dan akun login dibuat otomatis.' }}
                </p>
            </div>
            <button
                type="button"
                wire:click="closeModals"
                aria-label="Tutup modal"
                class="p-1.5 rounded-md text-stone-400 hover:text-stone-700 hover:bg-stone-100 transition-colors"
            >
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form wire:submit="save" class="flex flex-col flex-1 min-h-0">
            <div class="p-6 space-y-4 overflow-y-auto flex-1">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="member_name" value="Nama Lengkap *" />
                        <x-text-input wire:model="name" id="member_name" type="text" class="mt-1 block w-full" placeholder="Contoh: Siti Rahayu" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="member_nik" value="NIK (16 Digit) *" />
                        <x-text-input wire:model="nik" id="member_nik" type="text" maxlength="16" class="mt-1 block w-full font-mono" placeholder="5101010101900002" required />
                        <x-input-error :messages="$errors->get('nik')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="member_email" value="Email Akun Login *" />
                        <x-text-input wire:model="email" id="member_email" type="email" class="mt-1 block w-full" placeholder="anggota@koperasi.test" required />
                        <x-input-error :messages="$errors->get('email')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="member_password" :value="$editingMemberId ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi Awal *'" />
                        <x-text-input
                            wire:model="password"
                            id="member_password"
                            type="password"
                            class="mt-1 block w-full"
                            :placeholder="$editingMemberId ? 'Kosongkan jika tidak diganti' : 'Minimal 8 karakter'"
                            :required="! $editingMemberId"
                        />
                        <x-input-error :messages="$errors->get('password')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="member_phone" value="No. Telepon / WhatsApp" />
                        <x-text-input wire:model="phone" id="member_phone" type="text" class="mt-1 block w-full" placeholder="081234567890" />
                        <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="member_join_date" value="Tanggal Bergabung *" />
                        <x-text-input wire:model="join_date" id="member_join_date" type="date" class="mt-1 block w-full" required />
                        <x-input-error :messages="$errors->get('join_date')" class="mt-1" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="member_status" value="Status Keanggotaan *" />
                        <select
                            wire:model="status"
                            id="member_status"
                            class="mt-1 block w-full bg-white border-stone-300 text-stone-900 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm"
                        >
                            <option value="active">Aktif (Akses Login Aktif)</option>
                            <option value="inactive">Nonaktif (Akses Login Diblokir)</option>
                            <option value="resigned">Mengundurkan Diri (Akses Diblokir)</option>
                        </select>
                        <x-input-error :messages="$errors->get('status')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="member_ktp" value="Foto KTP (JPG/PNG/WEBP, maks 2MB)" />
                        <input
                            wire:model="ktp_photo"
                            id="member_ktp"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="mt-1 block w-full text-xs text-stone-600 file:mr-3 file:py-2 file:px-3 file:rounded-md file:border file:border-stone-300 file:text-xs file:font-medium file:bg-stone-50 file:text-stone-700 hover:file:bg-stone-100"
                        >
                        <div wire:loading wire:target="ktp_photo" class="text-xs text-stone-500 mt-1">
                            Mengunggah pratinjau foto...
                        </div>
                        <x-input-error :messages="$errors->get('ktp_photo')" class="mt-1" />
                    </div>
                </div>

                @if ($ktp_photo)
                    <div class="border border-stone-200 rounded-md p-3 bg-stone-50/70">
                        <p class="text-xs font-medium text-stone-600 mb-2">Pratinjau Foto KTP Baru:</p>
                        <img src="{{ $ktp_photo->temporaryUrl() }}" alt="Pratinjau KTP" class="h-28 rounded border border-stone-200 object-cover">
                    </div>
                @elseif ($existingKtpPhoto)
                    <div class="border border-stone-200 rounded-md p-3 bg-stone-50/70">
                        <p class="text-xs font-medium text-stone-600 mb-2">Foto KTP Tersimpan Saat Ini:</p>
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($existingKtpPhoto) }}" alt="Foto KTP" class="h-28 rounded border border-stone-200 object-cover">
                    </div>
                @endif

                <div>
                    <x-input-label for="member_address" value="Alamat Lengkap" />
                    <textarea
                        wire:model="address"
                        id="member_address"
                        rows="2"
                        placeholder="Banjar / Dusun, Desa..."
                        class="mt-1 block w-full bg-white border-stone-300 text-stone-900 placeholder-stone-400 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm"
                    ></textarea>
                    <x-input-error :messages="$errors->get('address')" class="mt-1" />
                </div>
            </div>

            <div class="px-6 py-3.5 bg-stone-50/80 border-t border-stone-200 flex items-center justify-end gap-2.5 shrink-0">
                <x-secondary-button wire:click="closeModals">
                    Batal
                </x-secondary-button>
                <x-primary-button wire:loading.attr="disabled" wire:target="save,ktp_photo">
                    {{ $editingMemberId ? 'Simpan Perubahan' : 'Simpan Anggota' }}
                </x-primary-button>
            </div>
        </form>
    </x-modal-dialog>

    <!-- Modal Detail Anggota -->
    <x-modal-dialog name="showDetailModal" max-width="xl">
        @if ($detailMember)
            <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between shrink-0 bg-white">
                <div>
                    <p class="font-mono text-xs text-stone-500">{{ $detailMember->member_code }}</p>
                    <h3 class="text-base font-semibold text-stone-900">{{ $detailMember->user?->name ?? '-' }}</h3>
                </div>
                <button
                    type="button"
                    wire:click="closeModals"
                    aria-label="Tutup detail"
                    class="p-1.5 rounded-md text-stone-400 hover:text-stone-700 hover:bg-stone-100 transition-colors"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-6 space-y-5 text-sm overflow-y-auto flex-1">
                <dl class="divide-y divide-stone-100">
                    <div class="py-2 flex justify-between gap-4">
                        <dt class="text-stone-500">NIK</dt>
                        <dd class="font-mono font-medium text-stone-900 tabular-nums">{{ $detailMember->nik }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-4">
                        <dt class="text-stone-500">Email Login</dt>
                        <dd class="text-stone-900">{{ $detailMember->user?->email ?? '-' }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-4">
                        <dt class="text-stone-500">No. Telepon</dt>
                        <dd class="text-stone-900 tabular-nums">{{ $detailMember->phone ?: '-' }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-4">
                        <dt class="text-stone-500">Tanggal Bergabung</dt>
                        <dd class="font-mono text-stone-900 tabular-nums">{{ $detailMember->join_date?->format('d/m/Y') }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-4">
                        <dt class="text-stone-500">Status Login</dt>
                        <dd class="font-medium {{ $detailMember->user?->is_active ? 'text-emerald-800' : 'text-rose-700' }}">
                            {{ $detailMember->user?->is_active ? 'Aktif (Dapat Login)' : 'Nonaktif (Diblokir)' }}
                        </dd>
                    </div>
                    <div class="py-2 flex justify-between gap-4">
                        <dt class="text-stone-500 shrink-0">Alamat</dt>
                        <dd class="text-stone-900 text-right">{{ $detailMember->address ?: '-' }}</dd>
                    </div>
                </dl>

                <!-- Ringkasan Saldo Simpanan Anggota -->
                <div class="border border-stone-200 rounded-md p-4 bg-stone-50/70">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Ringkasan Simpanan Aktif</p>
                        <p class="text-sm font-bold text-emerald-900 tabular-nums">
                            Rp {{ number_format($detailBalances['total'], 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-stone-200 text-xs">
                        <div>
                            <p class="text-stone-500">Pokok</p>
                            <p class="font-semibold text-stone-900 tabular-nums">Rp {{ number_format($detailBalances['pokok'], 0, ',', '.') }}</p>
                        </div>
                        <div>
                            <p class="text-stone-500">Wajib</p>
                            <p class="font-semibold text-stone-900 tabular-nums">Rp {{ number_format($detailBalances['wajib'], 0, ',', '.') }}</p>
                        </div>
                        <div>
                            <p class="text-stone-500">Sukarela</p>
                            <p class="font-semibold text-stone-900 tabular-nums">Rp {{ number_format($detailBalances['sukarela'], 0, ',', '.') }}</p>
                        </div>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500 mb-2">Dokumen Foto KTP</p>
                    @if ($detailMember->ktp_photo)
                        <img
                            src="{{ \Illuminate\Support\Facades\Storage::url($detailMember->ktp_photo) }}"
                            alt="KTP {{ $detailMember->user?->name }}"
                            class="w-full max-h-60 object-contain rounded border border-stone-200 bg-stone-50"
                        >
                    @else
                        <p class="text-xs text-stone-500 italic">Foto KTP belum diunggah.</p>
                    @endif
                </div>
            </div>

            <div class="px-6 py-3.5 bg-stone-50/80 border-t border-stone-200 flex justify-end shrink-0">
                <x-secondary-button wire:click="closeModals">Tutup</x-secondary-button>
            </div>
        @endif
    </x-modal-dialog>

    <!-- Modal Konfirmasi Arsipkan (Soft Delete) -->
    <x-modal-dialog name="showArchiveModal" max-width="md">
        <div class="p-6 space-y-3">
            <div class="flex items-start gap-3">
                <span class="w-9 h-9 rounded-full bg-rose-50 border border-rose-200 text-rose-700 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0-3-3m3 3 3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
                    </svg>
                </span>
                <div>
                    <h3 class="text-base font-semibold text-stone-900">Arsipkan Data Anggota?</h3>
                    <p class="text-sm text-stone-600 leading-relaxed mt-1">
                        Anggota <span class="font-semibold text-stone-900">{{ $archivingMemberName }}</span> akan diarsipkan (soft delete) dan akses loginnya langsung dinonaktifkan. Riwayat transaksi keuangan sebelumnya tetap terjaga.
                    </p>
                </div>
            </div>
        </div>
        <div class="px-6 py-3.5 bg-stone-50/80 border-t border-stone-200 flex items-center justify-end gap-2.5 shrink-0">
            <x-secondary-button wire:click="closeModals">Batal</x-secondary-button>
            <button
                type="button"
                wire:click="confirmArchive"
                class="inline-flex items-center justify-center px-4 py-2 rounded-md bg-rose-700 text-white text-sm font-semibold hover:bg-rose-800 active:scale-95 transition-all"
            >
                Ya, Arsipkan
            </button>
        </div>
    </x-modal-dialog>
</div>
