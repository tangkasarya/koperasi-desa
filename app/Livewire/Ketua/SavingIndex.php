<?php

namespace App\Livewire\Ketua;

use App\Services\SavingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Data Simpanan')]
class SavingIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public string $typeFilter = '';
    public string $directionFilter = '';
    public string $monthFilter = '';
    public string $yearFilter = '';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedTypeFilter(): void { $this->resetPage(); }
    public function updatedDirectionFilter(): void { $this->resetPage(); }
    public function updatedMonthFilter(): void { $this->resetPage(); }
    public function updatedYearFilter(): void { $this->resetPage(); }

    public function resetFilters(): void
    {
        $this->reset(['search', 'typeFilter', 'directionFilter', 'monthFilter', 'yearFilter']);
        $this->resetPage();
    }

    public function render(SavingService $savingService): View
    {
        $filters = [
            'search' => $this->search,
            'type' => $this->typeFilter,
            'direction' => $this->directionFilter,
            'month' => $this->monthFilter,
            'year' => $this->yearFilter,
            'void_status' => 'all',
        ];

        return view('livewire.ketua.saving-index', [
            'transactions' => $savingService->getPaginatedTransactions($filters, null, 12),
            'summary' => $savingService->getFilteredSummary($filters, null),
            'years' => range((int) now()->year + 1, 2024),
        ]);
    }
}
