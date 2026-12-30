<?php

namespace App\Services;

use App\Models\CashFlow;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\SavingTransaction;
use App\Models\Setting;
use Carbon\Carbon;

class ReportService
{
    /**
     * Rekap seluruh anggota beserta rincian saldo simpanan aktif dan jumlah pinjaman aktif.
     */
    public function getMembersReport(): array
    {
        $members = Member::query()
            ->with('user')
            ->withCount([
                'loans as active_loans_count' => fn ($q) => $q->where('status', 'active'),
            ])
            ->orderBy('member_code')
            ->get();

        // Ambil agregasi simpanan aktif seluruh anggota dalam 1 query (menghindari N+1)
        $savingAgg = SavingTransaction::query()
            ->where('is_void', false)
            ->selectRaw("member_id, type, SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END) as net_amount")
            ->groupBy('member_id', 'type')
            ->get()
            ->groupBy('member_id');

        $rows = [];
        $totals = ['pokok' => 0.0, 'wajib' => 0.0, 'sukarela' => 0.0, 'total' => 0.0];

        foreach ($members as $member) {
            $memberSavings = $savingAgg->get($member->id, collect())->pluck('net_amount', 'type');
            $pokok = round((float) ($memberSavings['pokok'] ?? 0), 2);
            $wajib = round((float) ($memberSavings['wajib'] ?? 0), 2);
            $sukarela = round((float) ($memberSavings['sukarela'] ?? 0), 2);
            $total = round($pokok + $wajib + $sukarela, 2);

            $totals['pokok'] = round($totals['pokok'] + $pokok, 2);
            $totals['wajib'] = round($totals['wajib'] + $wajib, 2);
            $totals['sukarela'] = round($totals['sukarela'] + $sukarela, 2);
            $totals['total'] = round($totals['total'] + $total, 2);

            $rows[] = [
                'member_code' => $member->member_code,
                'name' => $member->user?->name ?? '-',
                'nik' => $member->nik,
                'phone' => $member->phone ?: '-',
                'join_date' => $member->join_date?->format('d/m/Y') ?? '-',
                'status' => $member->status,
                'pokok' => $pokok,
                'wajib' => $wajib,
                'sukarela' => $sukarela,
                'total_savings' => $total,
                'active_loans_count' => (int) $member->active_loans_count,
            ];
        }

        return [
            'rows' => $rows,
            'totals' => $totals,
            'count' => count($rows),
        ];
    }

    /**
     * Rekap transaksi simpanan aktif (non-void) berdasarkan tahun dan optional bulan.
     */
    public function getSavingsReport(int $year, ?int $month = null): array
    {
        $transactions = SavingTransaction::query()
            ->with(['member.user', 'creator'])
            ->where('is_void', false)
            ->whereYear('transaction_date', $year)
            ->when($month !== null, fn ($q) => $q->whereMonth('transaction_date', $month))
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $totalIn = round((float) $transactions->where('direction', 'in')->sum('amount'), 2);
        $totalOut = round((float) $transactions->where('direction', 'out')->sum('amount'), 2);

        return [
            'transactions' => $transactions,
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'net' => round($totalIn - $totalOut, 2),
            'count' => $transactions->count(),
            'period_label' => $this->formatPeriodLabel($year, $month),
        ];
    }

    /**
     * Rekap pinjaman dan realisasi pembayaran angsuran berdasarkan tahun dan optional status.
     */
    public function getLoansReport(int $year, string $status = ''): array
    {
        $loans = Loan::query()
            ->with(['member.user', 'installments'])
            ->whereYear('applied_at', $year)
            ->when($status !== '' && in_array($status, LoanService::VALID_STATUSES, true), fn ($q) => $q->where('status', $status))
            ->orderBy('applied_at')
            ->orderBy('id')
            ->get();

        $rows = [];
        $totals = [
            'amount' => 0.0,
            'total_payable' => 0.0,
            'total_paid' => 0.0,
            'total_penalty' => 0.0,
            'remaining_principal' => 0.0,
        ];

        foreach ($loans as $loan) {
            $paidInstallments = $loan->installments->where('status', 'paid');
            $unpaidInstallments = $loan->installments->where('status', '!=', 'paid');

            $paidAmount = round((float) $paidInstallments->sum('total_paid'), 2);
            $penaltyAmount = round((float) $paidInstallments->sum('penalty_amount'), 2);
            $remainingPrincipal = $loan->status === 'active'
                ? round((float) $unpaidInstallments->sum('principal_amount'), 2)
                : 0.0;

            $totals['amount'] = round($totals['amount'] + (float) $loan->amount, 2);
            $totals['total_payable'] = round($totals['total_payable'] + (float) $loan->total_payable, 2);
            $totals['total_paid'] = round($totals['total_paid'] + $paidAmount, 2);
            $totals['total_penalty'] = round($totals['total_penalty'] + $penaltyAmount, 2);
            $totals['remaining_principal'] = round($totals['remaining_principal'] + $remainingPrincipal, 2);

            $rows[] = [
                'loan_code' => $loan->loan_code,
                'applied_at' => $loan->applied_at?->format('d/m/Y') ?? '-',
                'member_name' => $loan->member?->user?->name ?? '-',
                'member_code' => $loan->member?->member_code ?? '-',
                'amount' => (float) $loan->amount,
                'tenor_months' => (int) $loan->tenor_months,
                'interest_rate' => (float) $loan->interest_rate,
                'total_payable' => (float) $loan->total_payable,
                'total_paid' => $paidAmount,
                'total_penalty' => $penaltyAmount,
                'remaining_principal' => $remainingPrincipal,
                'paid_count' => $paidInstallments->count(),
                'status' => $loan->status,
            ];
        }

        return [
            'rows' => $rows,
            'totals' => $totals,
            'count' => count($rows),
            'period_label' => "Tahun {$year}" . ($status !== '' ? ' (' . strtoupper($status) . ')' : ''),
        ];
    }

    /**
     * Rekap Buku Kas aktif (non-void) berdasarkan tahun dan optional bulan.
     */
    public function getCashFlowsReport(int $year, ?int $month = null): array
    {
        $flows = CashFlow::query()
            ->with('creator')
            ->where('is_void', false)
            ->whereYear('transaction_date', $year)
            ->when($month !== null, fn ($q) => $q->whereMonth('transaction_date', $month))
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $totalIn = round((float) $flows->where('type', 'in')->sum('amount'), 2);
        $totalOut = round((float) $flows->where('type', 'out')->sum('amount'), 2);

        return [
            'flows' => $flows,
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'net' => round($totalIn - $totalOut, 2),
            'count' => $flows->count(),
            'period_label' => $this->formatPeriodLabel($year, $month),
        ];
    }

    /**
     * Perhitungan & simulasi pembagian SHU Tahunan:
     * - Jasa Modal (proporsional terhadap total simpanan aktif anggota sampai akhir tahun Y).
     * - Jasa Usaha (proporsional terhadap kontribusi bunga & denda angsuran yang dibayar anggota pada tahun Y).
     */
    public function calculateShu(int $year, ?float $overrideNetProfit = null): array
    {
        $jasaModalPct = round((float) Setting::getValue('shu_jasa_modal_persen', 25), 2);
        $jasaUsahaPct = round((float) Setting::getValue('shu_jasa_usaha_persen', 20), 2);

        // 1. Hitung pendapatan & beban riil tahun berjalan
        $paidInstallmentsYear = LoanInstallment::query()
            ->with('loan')
            ->where('status', 'paid')
            ->whereYear('paid_at', $year)
            ->get();

        $interestIncome = round((float) $paidInstallmentsYear->sum('interest_amount'), 2);
        $penaltyIncome = round((float) $paidInstallmentsYear->sum('penalty_amount'), 2);

        $operationalIncome = round((float) CashFlow::query()
            ->where('is_void', false)
            ->where('category', 'operasional')
            ->where('type', 'in')
            ->whereYear('transaction_date', $year)
            ->sum('amount'), 2);

        $operationalExpense = round((float) CashFlow::query()
            ->where('is_void', false)
            ->where('category', 'operasional')
            ->where('type', 'out')
            ->whereYear('transaction_date', $year)
            ->sum('amount'), 2);

        $grossIncome = round($interestIncome + $penaltyIncome + $operationalIncome, 2);
        $calculatedNetProfit = round(max(0.0, $grossIncome - $operationalExpense), 2);
        $effectiveNetProfit = $overrideNetProfit !== null && $overrideNetProfit >= 0
            ? round($overrideNetProfit, 2)
            : $calculatedNetProfit;

        $poolJasaModal = round($effectiveNetProfit * ($jasaModalPct / 100), 2);
        $poolJasaUsaha = round($effectiveNetProfit * ($jasaUsahaPct / 100), 2);

        // 2. Hitung saldo simpanan aktif per anggota sampai akhir tahun Y
        $endOfYear = Carbon::create($year, 12, 31)->toDateString();

        $savingsByMember = SavingTransaction::query()
            ->where('is_void', false)
            ->whereDate('transaction_date', '<=', $endOfYear)
            ->selectRaw("member_id, SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END) as total_saving")
            ->groupBy('member_id')
            ->pluck('total_saving', 'member_id');

        // 3. Hitung kontribusi bunga + denda yang dibayar per anggota di tahun Y
        $usahaByMember = [];
        foreach ($paidInstallmentsYear as $ins) {
            $memberId = $ins->loan?->member_id;
            if ($memberId === null) {
                continue;
            }
            $contribution = (float) $ins->interest_amount + (float) $ins->penalty_amount;
            $usahaByMember[$memberId] = round(($usahaByMember[$memberId] ?? 0.0) + $contribution, 2);
        }

        $members = Member::query()
            ->with('user')
            ->orderBy('member_code')
            ->get();

        $totalAllSavings = 0.0;
        $totalAllUsaha = 0.0;

        foreach ($members as $member) {
            $savingVal = max(0.0, round((float) ($savingsByMember[$member->id] ?? 0), 2));
            $usahaVal = max(0.0, round((float) ($usahaByMember[$member->id] ?? 0), 2));
            $totalAllSavings = round($totalAllSavings + $savingVal, 2);
            $totalAllUsaha = round($totalAllUsaha + $usahaVal, 2);
        }

        $rows = [];
        $distributedTotal = 0.0;

        foreach ($members as $member) {
            $savingVal = max(0.0, round((float) ($savingsByMember[$member->id] ?? 0), 2));
            $usahaVal = max(0.0, round((float) ($usahaByMember[$member->id] ?? 0), 2));

            $jasaModal = $totalAllSavings > 0
                ? round(($savingVal / $totalAllSavings) * $poolJasaModal, 2)
                : 0.0;

            $jasaUsaha = $totalAllUsaha > 0
                ? round(($usahaVal / $totalAllUsaha) * $poolJasaUsaha, 2)
                : 0.0;

            $totalMemberShu = round($jasaModal + $jasaUsaha, 2);
            $distributedTotal = round($distributedTotal + $totalMemberShu, 2);

            $rows[] = [
                'member_id' => $member->id,
                'member_code' => $member->member_code,
                'name' => $member->user?->name ?? '-',
                'status' => $member->status,
                'saving_balance' => $savingVal,
                'usaha_contribution' => $usahaVal,
                'jasa_modal' => $jasaModal,
                'jasa_usaha' => $jasaUsaha,
                'total_shu' => $totalMemberShu,
            ];
        }

        return [
            'year' => $year,
            'jasa_modal_persen' => $jasaModalPct,
            'jasa_usaha_persen' => $jasaUsahaPct,
            'interest_income' => $interestIncome,
            'penalty_income' => $penaltyIncome,
            'operational_income' => $operationalIncome,
            'gross_income' => $grossIncome,
            'operational_expense' => $operationalExpense,
            'calculated_net_profit' => $calculatedNetProfit,
            'effective_net_profit' => $effectiveNetProfit,
            'is_simulated' => $overrideNetProfit !== null,
            'pool_jasa_modal' => $poolJasaModal,
            'pool_jasa_usaha' => $poolJasaUsaha,
            'total_all_savings' => $totalAllSavings,
            'total_all_usaha' => $totalAllUsaha,
            'distributed_total' => $distributedTotal,
            'rows' => $rows,
        ];
    }

    /**
     * Estimasi SHU khusus satu anggota (untuk halaman read-only Anggota).
     */
    public function getMemberShuEstimate(Member $member, int $year): array
    {
        $shu = $this->calculateShu($year);
        $memberRow = collect($shu['rows'])->firstWhere('member_id', $member->id) ?? [
            'member_id' => $member->id,
            'member_code' => $member->member_code,
            'name' => $member->user?->name ?? '-',
            'status' => $member->status,
            'saving_balance' => 0.0,
            'usaha_contribution' => 0.0,
            'jasa_modal' => 0.0,
            'jasa_usaha' => 0.0,
            'total_shu' => 0.0,
        ];

        return [
            'summary' => $shu,
            'member_row' => $memberRow,
        ];
    }

    protected function formatPeriodLabel(int $year, ?int $month): string
    {
        if ($month === null) {
            return "Tahun {$year}";
        }

        $monthName = Carbon::create()->month($month)->translatedFormat('F');

        return "{$monthName} {$year}";
    }
}
