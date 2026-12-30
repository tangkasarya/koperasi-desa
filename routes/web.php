<?php

use App\Http\Controllers\ReportExportController;
use App\Livewire\Admin\ActivityLogIndex as AdminActivityLogIndex;
use App\Livewire\Admin\CashFlowIndex as AdminCashFlowIndex;
use App\Livewire\Admin\LoanIndex as AdminLoanIndex;
use App\Livewire\Admin\MemberIndex as AdminMemberIndex;
use App\Livewire\Admin\SavingIndex as AdminSavingIndex;
use App\Livewire\Admin\SettingIndex as AdminSettingIndex;
use App\Livewire\Anggota\LoanIndex as AnggotaLoanIndex;
use App\Livewire\Anggota\SavingIndex as AnggotaSavingIndex;
use App\Livewire\Anggota\ShuIndex as AnggotaShuIndex;
use App\Livewire\Dashboard\AdminDashboard;
use App\Livewire\Dashboard\AnggotaDashboard;
use App\Livewire\Dashboard\KetuaDashboard;
use App\Livewire\Ketua\CashFlowIndex as KetuaCashFlowIndex;
use App\Livewire\Ketua\LoanIndex as KetuaLoanIndex;
use App\Livewire\Ketua\SavingIndex as KetuaSavingIndex;
use App\Livewire\Reports\ReportIndex;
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
    Route::get('members', AdminMemberIndex::class)->name('members.index');
    Route::get('savings', AdminSavingIndex::class)->name('savings.index');
    Route::get('loans', AdminLoanIndex::class)->name('loans.index');
    Route::get('cash-flows', AdminCashFlowIndex::class)->name('cash-flows.index');
    Route::get('reports', ReportIndex::class)->name('reports.index');
    Route::get('settings', AdminSettingIndex::class)->name('settings.index');
    Route::get('activity-logs', AdminActivityLogIndex::class)->name('activity-logs.index');
});

Route::prefix('ketua')->name('ketua.')->middleware(['auth', 'role:ketua'])->group(function () {
    Route::get('dashboard', KetuaDashboard::class)->name('dashboard');
    Route::get('savings', KetuaSavingIndex::class)->name('savings.index');
    Route::get('loans', KetuaLoanIndex::class)->name('loans.index');
    Route::get('cash-flows', KetuaCashFlowIndex::class)->name('cash-flows.index');
    Route::get('reports', ReportIndex::class)->name('reports.index');
});

Route::prefix('anggota')->name('anggota.')->middleware(['auth', 'role:anggota'])->group(function () {
    Route::get('dashboard', AnggotaDashboard::class)->name('dashboard');
    Route::get('savings', AnggotaSavingIndex::class)->name('savings.index');
    Route::get('loans', AnggotaLoanIndex::class)->name('loans.index');
    Route::get('shu', AnggotaShuIndex::class)->name('shu.index');
});

Route::middleware(['auth', 'role:admin,ketua'])->prefix('reports')->name('reports.')->group(function () {
    Route::get('print', [ReportExportController::class, 'print'])->name('print');
    Route::get('excel', [ReportExportController::class, 'excel'])->name('excel');
});

Route::view('profile', 'profile')
    ->middleware(['auth', 'role:admin,ketua,anggota'])
    ->name('profile');

require __DIR__.'/auth.php';
