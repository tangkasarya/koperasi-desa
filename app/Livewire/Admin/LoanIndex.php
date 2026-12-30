<?php

namespace App\Livewire\Admin;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Services\LoanService;
use App\Services\SavingService;
use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Pinjaman & Angsuran')]
class LoanIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';

    // Modal Pengajuan Pinjaman
    public bool $showApplyModal = false;
    public string $applyMemberId = '';
    public string $applyAmount = '';
    public string $applyTenor = '6';
    public string $applyPurpose = '';
    public string $applyDate = '';
    public float $applyMemberMaxPlafon = 0.0;
    public ?array $simulation = null;

    // Modal Detail & Jadwal Angsuran
    public bool $showDetailModal = false;
    public ?int $detailLoanId = null;

    // Modal Setujui & Cairkan
    public bool $showApproveModal = false;
    public ?int $approveLoanId = null;
    public string $approveLoanSummary = '';
    public string $disbursementDate = '';

    // Modal Tolak
    public bool $showRejectModal = false;
    public ?int $rejectLoanId = null;
    public string $rejectLoanSummary = '';
    public string $rejectionReason = '';

    // Modal Bayar Angsuran
    public bool $showPayModal = false;
    public ?int $payInstallmentId = null;
    public string $payInstallmentLabel = '';
    public string $paymentDate = '';
    public ?array $penaltyPreview = null;

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatusFilter(): void { $this->resetPage(); }

    public function updatedApplyMemberId(LoanService $loanService): void
    {
        if ($this->applyMemberId === '') {
            $this->applyMemberMaxPlafon = 0.0;
            return;
        }

        $member = Member::query()->find((int) $this->applyMemberId);
        $this->applyMemberMaxPlafon = $member ? $loanService->getMaxPlafon($member) : 0.0;
    }

    public function updatedApplyAmount(LoanService $loanService): void
    {
        $this->refreshSimulation($loanService);
    }

    public function updatedApplyTenor(LoanService $loanService): void
    {
        $this->refreshSimulation($loanService);
    }

    public function updatedPaymentDate(LoanService $loanService): void
    {
        $this->refreshPenaltyPreview($loanService);
    }

    public function openApplyModal(): void
    {
        $this->resetValidation();
        $this->applyMemberId = '';
        $this->applyAmount = '';
        $this->applyTenor = '6';
        $this->applyPurpose = '';
        $this->applyDate = now()->toDateString();
        $this->applyMemberMaxPlafon = 0.0;
        $this->simulation = null;
        $this->showApplyModal = true;
    }

    public function submitApply(LoanService $loanService): void
    {
        $validated = $this->validate([
            'applyMemberId' => ['required', 'integer', 'exists:members,id'],
            'applyAmount' => ['required', 'numeric', 'min:10000'],
            'applyTenor' => ['required', 'integer', 'min:1', 'max:60'],
            'applyDate' => ['required', 'date'],
            'applyPurpose' => ['nullable', 'string', 'max:255'],
        ], [
            'applyMemberId.required' => 'Pilih anggota peminjam terlebih dahulu.',
            'applyAmount.required' => 'Nominal pinjaman wajib diisi.',
            'applyAmount.min' => 'Nominal pinjaman minimal Rp 10.000.',
            'applyTenor.required' => 'Tenor pinjaman wajib diisi.',
            'applyTenor.min' => 'Tenor minimal 1 bulan.',
            'applyTenor.max' => 'Tenor maksimal 60 bulan.',
        ]);

        try {
            $member = Member::query()->with('user')->findOrFail((int) $validated['applyMemberId']);
            $loan = $loanService->apply($member, [
                'amount' => (float) $validated['applyAmount'],
                'tenor_months' => (int) $validated['applyTenor'],
                'applied_at' => $validated['applyDate'],
                'purpose' => $validated['applyPurpose'] ?: null,
            ], (int) auth()->id());

            $this->closeModals();
            $this->dispatch('toast', type: 'success', message: "Pengajuan pinjaman {$loan->loan_code} atas nama {$member->user?->name} berhasil dicatat.");
        } catch (DomainException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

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
            $this->dispatch('toast', type: 'success', message: "Pinjaman {$approved->loan_code} disetujui & dicairkan. {$approved->tenor_months} jadwal angsuran telah dibuat.");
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

    public function openPayModal(int $installmentId, LoanService $loanService): void
    {
        $this->resetValidation();
        $installment = LoanInstallment::query()->with('loan.member.user')->findOrFail($installmentId);

        $this->payInstallmentId = $installment->id;
        $this->payInstallmentLabel = "Angsuran ke-{$installment->installment_number} — {$installment->loan?->loan_code} ({$installment->loan?->member?->user?->name})";
        $this->paymentDate = now()->toDateString();
        $this->penaltyPreview = $loanService->calculatePenalty($installment, $this->paymentDate);
        $this->showPayModal = true;
    }

    public function confirmPayInstallment(LoanService $loanService): void
    {
        $this->validate([
            'paymentDate' => ['required', 'date'],
        ], [
            'paymentDate.required' => 'Tanggal pembayaran wajib diisi.',
        ]);

        if ($this->payInstallmentId === null) {
            return;
        }

        try {
            $installment = LoanInstallment::query()->findOrFail($this->payInstallmentId);
            $paid = $loanService->payInstallment($installment, (int) auth()->id(), $this->paymentDate);
            $loan = $paid->loan()->first();

            $this->showPayModal = false;
            $lunasText = $loan && $loan->status === 'paid_off' ? ' Seluruh angsuran LUNAS!' : '';
            $this->dispatch(
                'toast',
                type: 'success',
                message: "Angsuran ke-{$paid->installment_number} sebesar Rp " . number_format((float) $paid->total_paid, 0, ',', '.') . " berhasil dicatat.{$lunasText}"
            );
        } catch (DomainException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function closeModals(): void
    {
        $this->showApplyModal = false;
        $this->showDetailModal = false;
        $this->showApproveModal = false;
        $this->showRejectModal = false;
        $this->showPayModal = false;
        $this->resetValidation();
    }

    protected function refreshSimulation(LoanService $loanService): void
    {
        $amount = (float) $this->applyAmount;
        $tenor = (int) $this->applyTenor;

        if ($amount <= 0 || $tenor < 1) {
            $this->simulation = null;
            return;
        }

        try {
            $this->simulation = $loanService->simulate($amount, $tenor);
        } catch (DomainException) {
            $this->simulation = null;
        }
    }

    protected function refreshPenaltyPreview(LoanService $loanService): void
    {
        if ($this->payInstallmentId === null || $this->paymentDate === '') {
            return;
        }

        $installment = LoanInstallment::query()->find($this->payInstallmentId);
        if ($installment) {
            $this->penaltyPreview = $loanService->calculatePenalty($installment, $this->paymentDate);
        }
    }

    public function render(LoanService $loanService, SavingService $savingService): View
    {
        $detailLoan = $this->detailLoanId !== null
            ? $loanService->getLoanWithDetails($this->detailLoanId)
            : null;

        return view('livewire.admin.loan-index', [
            'loans' => $loanService->getPaginatedLoans($this->search, $this->statusFilter, null, 10),
            'summary' => $loanService->getStatusSummary(null),
            'activeMembers' => $savingService->getActiveMembersForSelect(),
            'detailLoan' => $detailLoan,
        ]);
    }
}
