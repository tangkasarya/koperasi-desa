<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pengaturan Default KSP Desa
        $settings = [
            ['key' => 'koperasi_name', 'value' => 'Koperasi Simpan Pinjam Desa Maju', 'label' => 'Nama Koperasi'],
            ['key' => 'simpanan_pokok', 'value' => '100000', 'label' => 'Nominal Simpanan Pokok (Rp)'],
            ['key' => 'simpanan_wajib', 'value' => '25000', 'label' => 'Nominal Simpanan Wajib / Bulan (Rp)'],
            ['key' => 'bunga_pinjaman_persen', 'value' => '1.5', 'label' => 'Bunga Pinjaman Flat / Bulan (%)'],
            ['key' => 'denda_harian_persen', 'value' => '0.2', 'label' => 'Denda Keterlambatan / Hari (%)'],
            ['key' => 'maks_plafon_kali_simpanan', 'value' => '3', 'label' => 'Batas Maksimal Pinjaman (x Total Simpanan)'],
            ['key' => 'shu_jasa_modal_persen', 'value' => '25', 'label' => 'Alokasi SHU Jasa Modal (%)'],
            ['key' => 'shu_jasa_usaha_persen', 'value' => '20', 'label' => 'Alokasi SHU Jasa Usaha (%)'],
        ];

        foreach ($settings as $item) {
            Setting::updateOrCreate(['key' => $item['key']], $item);
        }

        // 2. Akun Admin / Bendahara
        User::updateOrCreate(
            ['email' => 'admin@koperasi.test'],
            [
                'name' => 'Admin Bendahara',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        // 3. Akun Ketua Koperasi
        User::updateOrCreate(
            ['email' => 'ketua@koperasi.test'],
            [
                'name' => 'Ketua Koperasi',
                'password' => Hash::make('password'),
                'role' => 'ketua',
                'is_active' => true,
            ]
        );

        // 4. Akun Contoh Anggota + Profil Member
        $anggotaUser = User::updateOrCreate(
            ['email' => 'anggota@koperasi.test'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'role' => 'anggota',
                'is_active' => true,
            ]
        );

        Member::updateOrCreate(
            ['user_id' => $anggotaUser->id],
            [
                'member_code' => 'KOP-2026-0001',
                'nik' => '5101010101900001',
                'phone' => '081234567890',
                'address' => 'Banjar Tengah, Desa Maju',
                'join_date' => now()->toDateString(),
                'status' => 'active',
            ]
        );
    }
}
