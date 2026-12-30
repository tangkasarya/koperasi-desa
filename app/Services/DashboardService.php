<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\CashFlow;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\SavingTransaction;

class DashboardService
{
    public function __construct(
        protected SavingService $savingService,
        protected LoanService $loanService,
    ) {}

    /**
     * Ringkasan metrik operasional & keuangan untuk Dashboard Admin / Bendahara.
     */
    public function getAdminSummary(): array
    {
        $this->loanService->syncOverdueInstallments();

        $core = $this->getCooperativeCoreMetrics();

        return array_merge($core, [
            'pending_loans' => Loan::query()
                ->with('member.user')
                ->where('status', 'pending')
                ->latest('applied_at')
                ->latest('id')
                ->limit(5)
                ->get(),
            'recent_cash_flows' => CashFlow::query()
                ->with('creator')
                ->where('is_void', false)
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
            'recent_activities' => ActivityLog::query()
                ->with('user')
                ->latest('created_at')
                ->latest('id')
                ->limit(5)
                ->get(),
        ]);
    }

    /**
     * Ringkasan eksekutif & daftar pengawasan untuk Dashboard Ketua Koperasi.
     */
    public function getKetuaSummary(): array
    {
        $this->loanService->syncOverdueInstallments();

        $core = $this->getCooperativeCoreMetrics();

        return array_merge($core, [
            'pending_loans' => Loan::query()
                ->with('member.user')
                ->where('status', 'pending')
                ->latest('applied_at')
                ->latest('id')
                ->limit(8)
                ->get(),
            'overdue_installments' => LoanInstallment::query()
                ->with('loan.member.user')
                ->where('status', 'overdue')
                ->whereHas('loan', fn ($q) => $q->where('status', 'active'))
                ->orderBy('due_date')
                ->limit(5)
                ->get(),
        ]);
    }

    /**
     * Ringkasan keuangan pribadi untuk Dashboard Anggota (dibatasi khusus milik anggota sendiri).
     */
    public function getAnggotaSummary(Member $member): array
    {
        $ongoingLoan = Loan::query()
            ->where('member_id', $member->id)
            ->whereIn('status', ['pending', 'approved', 'active'])
            ->latest('id')
            ->first();

        if ($ongoingLoan !== null && $ongoingLoan->status === 'active') {
            $this->loanService->syncOverdueInstallments($ongoingLoan);
            $ongoingLoan->load(['installments' => fn ($q) => $q->orderBy('installment_number')]);
        }

        $balances = $this->savingService->getBalancesSummary($member);
        $maxPlafon = $this->loanService->getMaxPlafon($member);

        $remainingLoanBalance = 0.0;
        $paidInstallmentsCount = 0;
        $nextInstallment = null;
        $nextInstallmentPenalty = null;

        if ($ongoingLoan !== null && $ongoingLoan->status === 'active') {
            $unpaidInstallments = $ongoingLoan->installments->where('status', '!=', 'paid');
            $paidInstallmentsCount = $ongoingLoan->installments->where('status', 'paid')->count();

            $remainingLoanBalance = round(
                $unpaidInstallments->sum(fn (LoanInstallment $ins) => (float) $ins->principal_amount + (float) $ins->interest_amount),
                2
            );

            $nextInstallment = $unpaidInstallments->first();
            if ($nextInstallment !== null) {
                $nextInstallmentPenalty = $this->loanService->calculatePenalty($nextInstallment);
            }
        }

        $recentSavings = SavingTransaction::query()
            ->where('member_id', $member->id)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return [
            'member' => $member,
            'balances' => $balances,
            'max_plafon' => $maxPlafon,
            'ongoing_loan' => $ongoingLoan,
            'paid_installments_count' => $paidInstallmentsCount,
            'remaining_loan_balance' => $remainingLoanBalance,
            'next_installment' => $nextInstallment,
            'next_installment_penalty' => $nextInstallmentPenalty,
            'recent_savings' => $recentSavings,
        ];
    }

    /**
     * Hitung metrik inti koperasi yang digunakan bersama oleh Admin dan Ketua.
     */
    protected function getCooperativeCoreMetrics(): array
    {
        $totalMembers = Member::query()->count();
        $activeMembers = Member::query()->where('status', 'active')->count();

        $savingTotals = [];
        foreach (SavingService::VALID_TYPES as $type) {
            $in = (float) SavingTransaction::query()
                ->where('type', $type)
                ->where('direction', 'in')
                ->where('is_void', false)
                ->sum('amount');

            $out = (float) SavingTransaction::query()
                ->where('type', $type)
                ->where('direction', 'out')
                ->where('is_void', false)
                ->sum('amount');

            $savingTotals[$type] = round($in - $out, 2);
        }

        $totalSavings = round(array_sum($savingTotals), 2);

        $cashInTotal = (float) CashFlow::query()
            ->where('type', 'in')
            ->where('is_void', false)
            ->sum('amount');

        $cashOutTotal = (float) CashFlow::query()
            ->where('type', 'out')
            ->where('is_void', false)
            ->sum('amount');

        $cashBalance = round($cashInTotal - $cashOutTotal, 2);

        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $cashInThisMonth = round((float) CashFlow::query()
            ->where('type', 'in')
            ->where('is_void', false)
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])
            ->sum('amount'), 2);

        $cashOutThisMonth = round((float) CashFlow::query()
            ->where('type', 'out')
            ->where('is_void', false)
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])
            ->sum('amount'), 2);

        $pendingLoansCount = Loan::query()->where('status', 'pending')->count();
        $activeLoansCount = Loan::query()->where('status', 'active')->count();

        $outstandingPrincipal = round((float) LoanInstallment::query()
            ->where('status', '!=', 'paid')
            ->whereHas('loan', fn ($q) => $q->where('status', 'active'))
            ->sum('principal_amount'), 2);

        $overdueInstallmentsCount = LoanInstallment::query()
            ->where('status', 'overdue')
            ->whereHas('loan', fn ($q) => $q->where('status', 'active'))
            ->count();

        return [
            'total_members' => $totalMembers,
            'active_members' => $activeMembers,
            'savings_breakdown' => $savingTotals,
            'total_savings' => $totalSavings,
            'cash_balance' => $cashBalance,
            'cash_in_this_month' => $cashInThisMonth,
            'cash_out_this_month' => $cashOutThisMonth,
            'pending_loans_count' => $pendingLoansCount,
            'active_loans_count' => $activeLoansCount,
            'outstanding_principal' => $outstandingPrincipal,
            'overdue_installments_count' => $overdueInstallmentsCount,
        ];
    }
}
