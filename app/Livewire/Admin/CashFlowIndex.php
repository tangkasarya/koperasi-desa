<?php

namespace App\Livewire\Admin;

use App\Models\CashFlow;
use App\Services\CashFlowService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Buku Kas Operasional')]
class CashFlowIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public string $typeFilter = '';
    public string $categoryFilter = '';
    public string $monthFilter = '';
    public string $yearFilter = '';
    public string $voidFilter = 'all';

    // Modal Catat Kas Manual
    public bool $showCreateModal = false;
    public string $type = 'out';
    public string $amount = '';
    public string $transaction_date = '';
    public string $description = '';

    // Modal Konfirmasi Void Kas Manual
    public bool $showVoidModal = false;
    public ?int $voidCashFlowId = null;
    public string $voidSummaryText = '';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedTypeFilter(): void { $this->resetPage(); }
    public function updatedCategoryFilter(): void { $this->resetPage(); }
    public function updatedMonthFilter(): void { $this->resetPage(); }
    public function updatedYearFilter(): void { $this->resetPage(); }
    public function updatedVoidFilter(): void { $this->resetPage(); }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->type = 'out';
        $this->amount = '';
        $this->transaction_date = now()->toDateString();
        $this->description = '';
        $this->showCreateModal = true;
    }

    public function submitCreate(CashFlowService $cashFlowService): void
    {
        $validated = $this->validate([
            'type' => ['required', Rule::in(CashFlowService::VALID_TYPES)],
            'amount' => ['required', 'numeric', 'min:1'],
            'transaction_date' => ['required', 'date'],
            'description' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'amount.required' => 'Nominal wajib diisi.',
            'amount.min' => 'Nominal harus lebih dari Rp 0.',
            'transaction_date.required' => 'Tanggal transaksi wajib diisi.',
            'description.required' => 'Keterangan transaksi wajib diisi.',
            'description.min' => 'Keterangan minimal 5 karakter.',
        ]);

        try {
            $flow = $cashFlowService->recordManual($validated, (int) auth()->id());
            $this->closeModals();
            $label = $flow->type === 'in' ? 'Kas Masuk' : 'Kas Keluar';
            $this->dispatch('toast', type: 'success', message: "{$label} operasional sebesar Rp " . number_format((float) $flow->amount, 0, ',', '.') . ' berhasil dicatat.');
        } catch (DomainException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function openVoidModal(int $cashFlowId): void
    {
        $flow = CashFlow::query()->findOrFail($cashFlowId);
        $this->voidCashFlowId = $flow->id;
        $label = $flow->type === 'in' ? 'Kas Masuk' : 'Kas Keluar';
        $this->voidSummaryText = "{$label} ({$flow->transaction_date?->format('d/m/Y')}): {$flow->description} — Rp " . number_format((float) $flow->amount, 0, ',', '.');
        $this->showVoidModal = true;
    }

    public function confirmVoid(CashFlowService $cashFlowService): void
    {
        if ($this->voidCashFlowId === null) {
            return;
        }

        try {
            $flow = CashFlow::query()->findOrFail($this->voidCashFlowId);
            $cashFlowService->voidManual($flow, (int) auth()->id());
            $this->closeModals();
            $this->dispatch('toast', type: 'success', message: "Entri buku kas #{$flow->id} berhasil dibatalkan (void).");
        } catch (DomainException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
            $this->showVoidModal = false;
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'typeFilter', 'categoryFilter', 'monthFilter', 'yearFilter']);
        $this->voidFilter = 'all';
        $this->resetPage();
    }

    public function closeModals(): void
    {
        $this->showCreateModal = false;
        $this->showVoidModal = false;
        $this->resetValidation();
    }

    public function render(CashFlowService $cashFlowService): View
    {
        $filters = [
            'search' => $this->search,
            'type' => $this->typeFilter,
            'category' => $this->categoryFilter,
            'month' => $this->monthFilter,
            'year' => $this->yearFilter,
            'void_status' => $this->voidFilter,
        ];

        return view('livewire.admin.cash-flow-index', [
            'cashFlows' => $cashFlowService->getPaginatedList($filters, 15),
            'summary' => $cashFlowService->getSummary($filters),
            'years' => range((int) now()->year + 1, 2024),
        ]);
    }
}
