<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(['layouts.app', 'layouts.guest', 'welcome'], function ($view): void {
            try {
                $koperasiName = (string) Setting::getValue('koperasi_name', 'Koperasi Simpan Pinjam Desa');
            } catch (\Throwable) {
                $koperasiName = 'Koperasi Simpan Pinjam Desa';
            }

            $view->with('koperasiName', $koperasiName);
        });

        View::composer('welcome', function ($view): void {
            try {
                $rates = [
                    'simpanan_pokok' => (float) Setting::getValue('simpanan_pokok', 100000),
                    'simpanan_wajib' => (float) Setting::getValue('simpanan_wajib', 25000),
                    'bunga_pinjaman_persen' => (float) Setting::getValue('bunga_pinjaman_persen', 1.5),
                    'maks_plafon_kali_simpanan' => (float) Setting::getValue('maks_plafon_kali_simpanan', 3),
                ];
            } catch (\Throwable) {
                $rates = [
                    'simpanan_pokok' => 100000,
                    'simpanan_wajib' => 25000,
                    'bunga_pinjaman_persen' => 1.5,
                    'maks_plafon_kali_simpanan' => 3,
                ];
            }

            $view->with('koperasiRates', $rates);
        });
    }
}
