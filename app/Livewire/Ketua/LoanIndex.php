<?php

namespace App\Livewire\Ketua;

use App\Models\Loan;
use App\Services\LoanService;
use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Persetujuan Pinjaman')]
class LoanIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';

    // Modal Detail
    public bool $showDetailModal = false;
    public ?int $detailLoanId = null;

    // Modal Setujui
    public bool $showApproveModal = false;
    public ?int $approveLoanId = null;
    public string $approveLoanSummary = '';
    public string $disbursementDate = '';

    // Modal Tolak
    public bool $showRejectModal = false;
    public ?int $rejectLoanId = null;
    public string $rejectLoanSummary = '';
    public string $rejectionReason = '';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatusFilter(): void { $this->resetPage(); }

    public function openDetailModal(int $loanId): void
    {
        $this->detailLoanId = $loanId;
        $this->showDetailModal = true;
    }

    public function openApproveModal(int $loanId): void
    {
        $this->resetValidation();
        $loan = Loan::query()->with('member.user')->findOrFail($loanId);
        $this->approveLoanId = $loan->id;
        $this->approveLoanSummary = "{$loan->loan_code} — {$loan->member?->user?->name} sebesar Rp " . number_format((float) $loan->amount, 0, ',', '.') . " ({$loan->tenor_months} bulan)";
        $this->disbursementDate = now()->toDateString();
        $this->showApproveModal = true;
    }

    public function confirmApprove(LoanService $loanService): void
    {
        $this->validate([
            'disbursementDate' => ['required', 'date'],
        ], [
            'disbursementDate.required' => 'Tanggal pencairan wajib diisi.',
        ]);

        if ($this->approveLoanId === null) {
            return;
        }

        try {
            $loan = Loan::query()->findOrFail($this->approveLoanId);
            $approved = $loanService->approve($loan, (int) auth()->id(), $this->disbursementDate);
            $this->closeModals();
            $this->dispatch('toast', type: 'success', message: "Pinjaman {$approved->loan_code} berhasil disetujui & dicairkan.");
        } catch (DomainException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function openRejectModal(int $loanId): void
    {
        $this->resetValidation();
        $loan = Loan::query()->with('member.user')->findOrFail($loanId);
        $this->rejectLoanId = $loan->id;
        $this->rejectLoanSummary = "{$loan->loan_code} — {$loan->member?->user?->name} sebesar Rp " . number_format((float) $loan->amount, 0, ',', '.');
        $this->rejectionReason = '';
        $this->showRejectModal = true;
    }

    public function confirmReject(LoanService $loanService): void
    {
        $this->validate([
            'rejectionReason' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'rejectionReason.required' => 'Alasan penolakan wajib diisi.',
            'rejectionReason.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        if ($this->rejectLoanId === null) {
            return;
        }

        try {
            $loan = Loan::query()->findOrFail($this->rejectLoanId);
            $rejected = $loanService->reject($loan, $this->rejectionReason, (int) auth()->id());
            $this->closeModals();
            $this->dispatch('toast', type: 'success', message: "Pengajuan pinjaman {$rejected->loan_code} telah ditolak.");
        } catch (DomainException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function closeModals(): void
    {
        $this->showDetailModal = false;
        $this->showApproveModal = false;
        $this->showRejectModal = false;
        $this->resetValidation();
    }

    public function render(LoanService $loanService): View
    {
        $detailLoan = $this->detailLoanId !== null
            ? $loanService->getLoanWithDetails($this->detailLoanId)
            : null;

        return view('livewire.ketua.loan-index', [
            'loans' => $loanService->getPaginatedLoans($this->search, $this->statusFilter, null, 10),
            'summary' => $loanService->getStatusSummary(null),
            'detailLoan' => $detailLoan,
        ]);
    }
}
