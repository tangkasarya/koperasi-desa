<?php

use App\Livewire\Admin\MemberIndex;
use App\Livewire\Dashboard\AdminDashboard;
use App\Livewire\Dashboard\AnggotaDashboard;
use App\Livewire\Dashboard\KetuaDashboard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::get('dashboard', function (Request $request) {
    return match ($request->user()->role) {
        'admin' => redirect()->route('admin.dashboard'),
        'ketua' => redirect()->route('ketua.dashboard'),
        'anggota' => redirect()->route('anggota.dashboard'),
        default => abort(403, 'Role pengguna tidak dikenali.'),
    };
})->middleware(['auth', 'role:admin,ketua,anggota'])->name('dashboard');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('dashboard', AdminDashboard::class)->name('dashboard');
    Route::get('members', MemberIndex::class)->name('members.index');
});

Route::prefix('ketua')->name('ketua.')->middleware(['auth', 'role:ketua'])->group(function () {
    Route::get('dashboard', KetuaDashboard::class)->name('dashboard');
});

Route::prefix('anggota')->name('anggota.')->middleware(['auth', 'role:anggota'])->group(function () {
    Route::get('dashboard', AnggotaDashboard::class)->name('dashboard');
});

Route::view('profile', 'profile')
    ->middleware(['auth', 'role:admin,ketua,anggota'])
    ->name('profile');

require __DIR__.'/auth.php';
