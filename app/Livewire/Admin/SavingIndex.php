<?php

namespace App\Livewire\Admin;

use App\Models\Member;
use App\Models\SavingTransaction;
use App\Models\Setting;
use App\Services\SavingService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Transaksi Simpanan')]
class SavingIndex extends Component
{
    use WithPagination;

    // Filter tabel
    public string $search = '';
    public string $typeFilter = '';
    public string $directionFilter = '';
    public string $monthFilter = '';
    public string $yearFilter = '';
    public string $voidFilter = 'all';

    // Modal Setor Simpanan
    public bool $showDepositModal = false;
    public string $depositMemberId = '';
    public string $depositType = 'wajib';
    public string $depositAmount = '';
    public string $depositDate = '';
    public string $depositPeriodMonth = '';
    public string $depositPeriodYear = '';
    public string $depositNotes = '';
    public ?array $depositMemberBalances = null;

    // Modal Tarik Simpanan Sukarela
    public bool $showWithdrawModal = false;
    public string $withdrawMemberId = '';
    public string $withdrawAmount = '';
    public string $withdrawDate = '';
    public string $withdrawNotes = '';
    public float $withdrawAvailableSukarela = 0.0;

    // Modal Void Transaksi
    public bool $showVoidModal = false;
    public ?int $voidTransactionId = null;
    public string $voidSummaryText = '';
    public string $voidReason = '';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedTypeFilter(): void { $this->resetPage(); }
    public function updatedDirectionFilter(): void { $this->resetPage(); }
    public function updatedMonthFilter(): void { $this->resetPage(); }
    public function updatedYearFilter(): void { $this->resetPage(); }
    public function updatedVoidFilter(): void { $this->resetPage(); }

    public function updatedDepositType(): void
    {
        if ($this->depositType === 'pokok') {
            $this->depositAmount = (string) (int) Setting::getValue('simpanan_pokok', 100000);
        } elseif ($this->depositType === 'wajib') {
            $this->depositAmount = (string) (int) Setting::getValue('simpanan_wajib', 25000);
            if ($this->depositPeriodMonth === '') {
                $this->depositPeriodMonth = (string) now()->month;
            }
            if ($this->depositPeriodYear === '') {
                $this->depositPeriodYear = (string) now()->year;
            }
        } else {
            $this->depositAmount = '';
        }
    }

    public function updatedDepositMemberId(SavingService $savingService): void
    {
        if ($this->depositMemberId === '') {
            $this->depositMemberBalances = null;
            return;
        }

        $member = Member::query()->find((int) $this->depositMemberId);
        $this->depositMemberBalances = $member ? $savingService->getBalancesSummary($member) : null;
    }

    public function updatedWithdrawMemberId(SavingService $savingService): void
    {
        if ($this->withdrawMemberId === '') {
            $this->withdrawAvailableSukarela = 0.0;
            return;
        }

        $member = Member::query()->find((int) $this->withdrawMemberId);
        $this->withdrawAvailableSukarela = $member ? $savingService->getBalanceByType($member, 'sukarela') : 0.0;
    }

    public function openDepositModal(): void
    {
        $this->resetValidation();
        $this->depositMemberId = '';
        $this->depositType = 'wajib';
        $this->depositAmount = (string) (int) Setting::getValue('simpanan_wajib', 25000);
        $this->depositDate = now()->toDateString();
        $this->depositPeriodMonth = (string) now()->month;
        $this->depositPeriodYear = (string) now()->year;
        $this->depositNotes = '';
        $this->depositMemberBalances = null;
        $this->showDepositModal = true;
    }

    public function openWithdrawModal(): void
    {
        $this->resetValidation();
        $this->withdrawMemberId = '';
        $this->withdrawAmount = '';
        $this->withdrawDate = now()->toDateString();
        $this->withdrawNotes = '';
        $this->withdrawAvailableSukarela = 0.0;
        $this->showWithdrawModal = true;
    }

    public function openVoidModal(int $transactionId): void
    {
        $this->resetValidation();
        $tx = SavingTransaction::query()->with('member.user')->findOrFail($transactionId);
        $directionLabel = $tx->direction === 'in' ? 'Setoran' : 'Penarikan';
        $memberName = $tx->member?->user?->name ?? $tx->member?->member_code ?? '-';

        $this->voidTransactionId = $tx->id;
        $this->voidSummaryText = "{$directionLabel} Simpanan " . ucfirst($tx->type)
            . " oleh {$memberName} sebesar Rp " . number_format((float) $tx->amount, 0, ',', '.')
            . " ({$tx->transaction_date?->format('d/m/Y')})";
        $this->voidReason = '';
        $this->showVoidModal = true;
    }

    public function submitDeposit(SavingService $savingService): void
    {
        $validated = $this->validate([
            'depositMemberId' => ['required', 'integer', 'exists:members,id'],
            'depositType' => ['required', Rule::in(SavingService::VALID_TYPES)],
            'depositAmount' => ['required', 'numeric', 'min:1'],
            'depositDate' => ['required', 'date'],
            'depositPeriodMonth' => ['nullable', 'integer', 'between:1,12'],
            'depositPeriodYear' => ['nullable', 'integer', 'between:2020,2100'],
            'depositNotes' => ['nullable', 'string', 'max:255'],
        ], [
            'depositMemberId.required' => 'Pilih anggota terlebih dahulu.',
            'depositAmount.required' => 'Nominal setoran wajib diisi.',
            'depositAmount.min' => 'Nominal setoran harus lebih dari Rp 0.',
            'depositDate.required' => 'Tanggal transaksi wajib diisi.',
        ]);

        try {
            $member = Member::query()->with('user')->findOrFail((int) $validated['depositMemberId']);

            $tx = $savingService->deposit($member, [
                'type' => $validated['depositType'],
                'amount' => (float) $validated['depositAmount'],
                'transaction_date' => $validated['depositDate'],
                'period_month' => $validated['depositType'] === 'wajib' ? ($validated['depositPeriodMonth'] ?: null) : null,
                'period_year' => $validated['depositType'] === 'wajib' ? ($validated['depositPeriodYear'] ?: null) : null,
                'notes' => $validated['depositNotes'] ?: null,
            ], (int) auth()->id());

            $this->closeModals();
            $this->dispatch(
                'toast',
                type: 'success',
                message: 'Setoran simpanan ' . $tx->type . ' sebesar Rp ' . number_format((float) $tx->amount, 0, ',', '.') . ' untuk ' . ($member->user?->name ?? $member->member_code) . ' berhasil dicatat.'
            );
        } catch (DomainException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function submitWithdraw(SavingService $savingService): void
    {
        $validated = $this->validate([
            'withdrawMemberId' => ['required', 'integer', 'exists:members,id'],
            'withdrawAmount' => ['required', 'numeric', 'min:1'],
            'withdrawDate' => ['required', 'date'],
            'withdrawNotes' => ['nullable', 'string', 'max:255'],
        ], [
            'withdrawMemberId.required' => 'Pilih anggota terlebih dahulu.',
            'withdrawAmount.required' => 'Nominal penarikan wajib diisi.',
            'withdrawAmount.min' => 'Nominal penarikan harus lebih dari Rp 0.',
            'withdrawDate.required' => 'Tanggal transaksi wajib diisi.',
        ]);

        try {
            $member = Member::query()->with('user')->findOrFail((int) $validated['withdrawMemberId']);

            $tx = $savingService->withdraw($member, [
                'type' => 'sukarela',
                'amount' => (float) $validated['withdrawAmount'],
                'transaction_date' => $validated['withdrawDate'],
                'notes' => $validated['withdrawNotes'] ?: null,
            ], (int) auth()->id());

            $this->closeModals();
            $this->dispatch(
                'toast',
                type: 'success',
                message: 'Penarikan simpanan sukarela sebesar Rp ' . number_format((float) $tx->amount, 0, ',', '.') . ' untuk ' . ($member->user?->name ?? $member->member_code) . ' berhasil dicatat.'
            );
        } catch (DomainException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function confirmVoid(SavingService $savingService): void
    {
        $this->validate([
            'voidReason' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'voidReason.required' => 'Alasan pembatalan (void) wajib diisi.',
            'voidReason.min' => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        if ($this->voidTransactionId === null) {
            return;
        }

        try {
            $tx = SavingTransaction::query()->findOrFail($this->voidTransactionId);
            $savingService->void($tx, $this->voidReason, (int) auth()->id());
            $this->closeModals();
            $this->dispatch('toast', type: 'success', message: "Transaksi simpanan #{$tx->id} berhasil dibatalkan (void) dan saldo berjalan telah dihitung ulang.");
        } catch (DomainException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'typeFilter', 'directionFilter', 'monthFilter', 'yearFilter']);
        $this->voidFilter = 'all';
        $this->resetPage();
    }

    public function closeModals(): void
    {
        $this->showDepositModal = false;
        $this->showWithdrawModal = false;
        $this->showVoidModal = false;
        $this->resetValidation();
    }

    public function render(SavingService $savingService): View
    {
        $filters = [
            'search' => $this->search,
            'type' => $this->typeFilter,
            'direction' => $this->directionFilter,
            'month' => $this->monthFilter,
            'year' => $this->yearFilter,
            'void_status' => $this->voidFilter,
        ];

        return view('livewire.admin.saving-index', [
            'transactions' => $savingService->getPaginatedTransactions($filters, null, 12),
            'summary' => $savingService->getFilteredSummary($filters, null),
            'activeMembers' => $savingService->getActiveMembersForSelect(),
            'years' => range((int) now()->year + 1, 2024),
        ]);
    }
}
