<?php

namespace App\Livewire\Anggota;

use App\Services\LoanService;
use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Pinjaman & Angsuran Saya')]
class LoanIndex extends Component
{
    use WithPagination;

    // Modal Pengajuan Pinjaman Pribadi
    public bool $showApplyModal = false;
    public string $applyAmount = '';
    public string $applyTenor = '6';
    public string $applyPurpose = '';
    public ?array $simulation = null;

    // Modal Detail Jadwal Angsuran
    public bool $showDetailModal = false;
    public ?int $detailLoanId = null;

    public function updatedApplyAmount(LoanService $loanService): void
    {
        $this->refreshSimulation($loanService);
    }

    public function updatedApplyTenor(LoanService $loanService): void
    {
        $this->refreshSimulation($loanService);
    }

    public function openApplyModal(): void
    {
        $this->resetValidation();
        $this->applyAmount = '';
        $this->applyTenor = '6';
        $this->applyPurpose = '';
        $this->simulation = null;
        $this->showApplyModal = true;
    }

    public function submitApply(LoanService $loanService): void
    {
        $member = auth()->user()?->member;
        if (! $member) {
            $this->dispatch('toast', type: 'error', message: 'Profil keanggotaan Anda belum terhubung.');
            return;
        }

        $validated = $this->validate([
            'applyAmount' => ['required', 'numeric', 'min:10000'],
            'applyTenor' => ['required', 'integer', 'min:1', 'max:60'],
            'applyPurpose' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'applyAmount.required' => 'Nominal pinjaman wajib diisi.',
            'applyAmount.min' => 'Nominal pinjaman minimal Rp 10.000.',
            'applyTenor.required' => 'Tenor wajib diisi.',
            'applyTenor.min' => 'Tenor minimal 1 bulan.',
            'applyTenor.max' => 'Tenor maksimal 60 bulan.',
            'applyPurpose.required' => 'Keperluan pinjaman wajib diisi.',
            'applyPurpose.min' => 'Jelaskan keperluan pinjaman minimal 5 karakter.',
        ]);

        try {
            $loan = $loanService->apply($member, [
                'amount' => (float) $validated['applyAmount'],
                'tenor_months' => (int) $validated['applyTenor'],
                'purpose' => $validated['applyPurpose'],
            ], (int) auth()->id());

            $this->closeModals();
            $this->dispatch('toast', type: 'success', message: "Pengajuan pinjaman {$loan->loan_code} berhasil dikirim dan menunggu persetujuan pengurus.");
        } catch (DomainException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function openDetailModal(int $loanId): void
    {
        $this->detailLoanId = $loanId;
        $this->showDetailModal = true;
    }

    public function closeModals(): void
    {
        $this->showApplyModal = false;
        $this->showDetailModal = false;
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

    public function render(LoanService $loanService): View
    {
        $member = auth()->user()?->member;

        $detailLoan = ($member && $this->detailLoanId !== null)
            ? $loanService->getLoanWithDetails($this->detailLoanId, $member)
            : null;

        return view('livewire.anggota.loan-index', [
            'member' => $member,
            'maxPlafon' => $member ? $loanService->getMaxPlafon($member) : 0.0,
            'summary' => $member ? $loanService->getStatusSummary($member) : null,
            'loans' => $member ? $loanService->getPaginatedLoans('', '', $member, 10) : null,
            'detailLoan' => $detailLoan,
        ]);
    }
}
