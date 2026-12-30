<?php

namespace App\Livewire\Ketua;

use App\Services\CashFlowService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Buku Kas Koperasi')]
class CashFlowIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public string $typeFilter = '';
    public string $categoryFilter = '';
    public string $monthFilter = '';
    public string $yearFilter = '';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedTypeFilter(): void { $this->resetPage(); }
    public function updatedCategoryFilter(): void { $this->resetPage(); }
    public function updatedMonthFilter(): void { $this->resetPage(); }
    public function updatedYearFilter(): void { $this->resetPage(); }

    public function render(CashFlowService $cashFlowService): View
    {
        $filters = [
            'search' => $this->search,
            'type' => $this->typeFilter,
            'category' => $this->categoryFilter,
            'month' => $this->monthFilter,
            'year' => $this->yearFilter,
            'void_status' => 'all',
        ];

        return view('livewire.ketua.cash-flow-index', [
            'cashFlows' => $cashFlowService->getPaginatedList($filters, 15),
            'summary' => $cashFlowService->getSummary($filters),
            'years' => range((int) now()->year + 1, 2024),
        ]);
    }
}
