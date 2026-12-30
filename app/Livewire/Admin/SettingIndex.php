<?php

namespace App\Livewire\Admin;

use App\Services\SettingService;
use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Pengaturan Koperasi')]
class SettingIndex extends Component
{
    public string $koperasi_name = '';
    public string $simpanan_pokok = '';
    public string $simpanan_wajib = '';
    public string $bunga_pinjaman_persen = '';
    public string $denda_harian_persen = '';
    public string $maks_plafon_kali_simpanan = '';
    public string $shu_jasa_modal_persen = '';
    public string $shu_jasa_usaha_persen = '';

    public function mount(SettingService $settingService): void
    {
        $map = $settingService->getAllOrdered()->pluck('value', 'key');

        $this->koperasi_name = (string) ($map['koperasi_name'] ?? 'Koperasi Simpan Pinjam Desa Maju');
        $this->simpanan_pokok = (string) ($map['simpanan_pokok'] ?? '100000');
        $this->simpanan_wajib = (string) ($map['simpanan_wajib'] ?? '25000');
        $this->bunga_pinjaman_persen = (string) ($map['bunga_pinjaman_persen'] ?? '1.5');
        $this->denda_harian_persen = (string) ($map['denda_harian_persen'] ?? '0.2');
        $this->maks_plafon_kali_simpanan = (string) ($map['maks_plafon_kali_simpanan'] ?? '3');
        $this->shu_jasa_modal_persen = (string) ($map['shu_jasa_modal_persen'] ?? '25');
        $this->shu_jasa_usaha_persen = (string) ($map['shu_jasa_usaha_persen'] ?? '20');
    }

    public function save(SettingService $settingService): void
    {
        $validated = $this->validate([
            'koperasi_name' => ['required', 'string', 'min:3', 'max:150'],
            'simpanan_pokok' => ['required', 'numeric', 'min:0'],
            'simpanan_wajib' => ['required', 'numeric', 'min:0'],
            'bunga_pinjaman_persen' => ['required', 'numeric', 'min:0', 'max:50'],
            'denda_harian_persen' => ['required', 'numeric', 'min:0', 'max:20'],
            'maks_plafon_kali_simpanan' => ['required', 'numeric', 'min:0.5', 'max:20'],
            'shu_jasa_modal_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'shu_jasa_usaha_persen' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'koperasi_name.required' => 'Nama koperasi wajib diisi.',
            'simpanan_pokok.required' => 'Nominal simpanan pokok wajib diisi.',
            'simpanan_wajib.required' => 'Nominal simpanan wajib wajib diisi.',
            'bunga_pinjaman_persen.required' => 'Persentase bunga pinjaman wajib diisi.',
            'denda_harian_persen.required' => 'Persentase denda harian wajib diisi.',
            'maks_plafon_kali_simpanan.required' => 'Batas maksimal plafon wajib diisi.',
        ]);

        try {
            $changedCount = $settingService->updateBatch($validated);
            if ($changedCount === 0) {
                $this->dispatch('toast', type: 'success', message: 'Tidak ada perubahan pengaturan yang perlu disimpan.');
            } else {
                $this->dispatch('toast', type: 'success', message: "{$changedCount} parameter pengaturan koperasi berhasil diperbarui dan dicatat di log aktivitas.");
            }
        } catch (DomainException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function render(): View
    {
        return view('livewire.admin.setting-index');
    }
}
