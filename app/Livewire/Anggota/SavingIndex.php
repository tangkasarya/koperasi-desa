<?php

namespace App\Livewire\Anggota;

use App\Services\SavingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Simpanan Saya')]
class SavingIndex extends Component
{
    use WithPagination;

    public string $typeFilter = '';
    public string $monthFilter = '';
    public string $yearFilter = '';

    public function updatedTypeFilter(): void { $this->resetPage(); }
    public function updatedMonthFilter(): void { $this->resetPage(); }
    public function updatedYearFilter(): void { $this->resetPage(); }

    public function render(SavingService $savingService): View
    {
        $member = auth()->user()?->member;

        $filters = [
            'type' => $this->typeFilter,
            'month' => $this->monthFilter,
            'year' => $this->yearFilter,
            'void_status' => 'all',
        ];

        return view('livewire.anggota.saving-index', [
            'member' => $member,
            'balances' => $member ? $savingService->getBalancesSummary($member) : null,
            'transactions' => $member ? $savingService->getPaginatedTransactions($filters, $member, 12) : null,
            'years' => range((int) now()->year + 1, 2024),
        ]);
    }
}
