<div class="space-y-6 max-w-4xl">
    <div class="pb-4 border-b border-stone-200">
        <h2 class="text-xl font-bold tracking-tight text-stone-900">Pengaturan Parameter Koperasi</h2>
        <p class="text-sm text-stone-500 mt-0.5">
            Perubahan suku bunga hanya berlaku untuk pengajuan pinjaman baru; pinjaman lama tetap menggunakan snapshot saat diajukan.
        </p>
    </div>

    <form wire:submit="save" class="bg-white border border-stone-200 rounded-lg overflow-hidden">
        <div class="p-6 space-y-6">
            <div>
                <h3 class="text-xs font-semibold uppercase tracking-wider text-stone-500 mb-3">Identitas Koperasi</h3>
                <div>
                    <x-input-label for="koperasi_name" value="Nama Resmi Koperasi *" />
                    <x-text-input wire:model="koperasi_name" id="koperasi_name" type="text" class="mt-1 block w-full" required />
                    <x-input-error :messages="$errors->get('koperasi_name')" class="mt-1" />
                </div>
            </div>

            <div class="pt-5 border-t border-stone-200">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-stone-500 mb-3">Ketentuan Simpanan</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="simpanan_pokok" value="Nominal Simpanan Pokok (Rp) *" />
                        <x-text-input wire:model="simpanan_pokok" id="simpanan_pokok" type="number" step="1000" min="0" class="mt-1 block w-full font-mono tabular-nums" required />
                        <x-input-error :messages="$errors->get('simpanan_pokok')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="simpanan_wajib" value="Nominal Simpanan Wajib / Bulan (Rp) *" />
                        <x-text-input wire:model="simpanan_wajib" id="simpanan_wajib" type="number" step="1000" min="0" class="mt-1 block w-full font-mono tabular-nums" required />
                        <x-input-error :messages="$errors->get('simpanan_wajib')" class="mt-1" />
                    </div>
                </div>
            </div>

            <div class="pt-5 border-t border-stone-200">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-stone-500 mb-3">Ketentuan Pinjaman &amp; Denda</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <x-input-label for="bunga_pinjaman_persen" value="Bunga Flat / Bulan (%) *" />
                        <x-text-input wire:model="bunga_pinjaman_persen" id="bunga_pinjaman_persen" type="number" step="0.05" min="0" max="50" class="mt-1 block w-full font-mono tabular-nums" required />
                        <x-input-error :messages="$errors->get('bunga_pinjaman_persen')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="denda_harian_persen" value="Denda Keterlambatan / Hari (%) *" />
                        <x-text-input wire:model="denda_harian_persen" id="denda_harian_persen" type="number" step="0.05" min="0" max="20" class="mt-1 block w-full font-mono tabular-nums" required />
                        <x-input-error :messages="$errors->get('denda_harian_persen')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="maks_plafon_kali_simpanan" value="Maks. Plafon (× Simpanan) *" />
                        <x-text-input wire:model="maks_plafon_kali_simpanan" id="maks_plafon_kali_simpanan" type="number" step="0.5" min="0.5" max="20" class="mt-1 block w-full font-mono tabular-nums" required />
                        <x-input-error :messages="$errors->get('maks_plafon_kali_simpanan')" class="mt-1" />
                    </div>
                </div>
            </div>

            <div class="pt-5 border-t border-stone-200">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-stone-500 mb-3">Alokasi Pembagian SHU Tahunan</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="shu_jasa_modal_persen" value="SHU Jasa Modal / Simpanan (%) *" />
                        <x-text-input wire:model="shu_jasa_modal_persen" id="shu_jasa_modal_persen" type="number" step="0.5" min="0" max="100" class="mt-1 block w-full font-mono tabular-nums" required />
                        <x-input-error :messages="$errors->get('shu_jasa_modal_persen')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="shu_jasa_usaha_persen" value="SHU Jasa Usaha / Pinjaman (%) *" />
                        <x-text-input wire:model="shu_jasa_usaha_persen" id="shu_jasa_usaha_persen" type="number" step="0.5" min="0" max="100" class="mt-1 block w-full font-mono tabular-nums" required />
                        <x-input-error :messages="$errors->get('shu_jasa_usaha_persen')" class="mt-1" />
                    </div>
                </div>
            </div>
        </div>

        <div class="px-6 py-4 bg-stone-50/80 border-t border-stone-200 flex items-center justify-end">
            <x-primary-button wire:loading.attr="disabled">Simpan Pengaturan</x-primary-button>
        </div>
    </form>
</div>
