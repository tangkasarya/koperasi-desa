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
        View::composer('layouts.app', function ($view): void {
            try {
                $koperasiName = (string) Setting::getValue('koperasi_name', 'Koperasi Simpan Pinjam Desa');
            } catch (\Throwable) {
                $koperasiName = 'Koperasi Simpan Pinjam Desa';
            }

            $view->with('koperasiName', $koperasiName);
        });
    }
}
