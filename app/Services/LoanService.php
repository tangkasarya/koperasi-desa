<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\CashFlow;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class LoanService
{
    /**
     * Role yang diizinkan menyetujui atau menolak pengajuan pinjaman.
     */
    public const APPROVER_ROLES = ['ketua', 'admin'];
    public const VALID_STATUSES = ['pending', 'approved', 'rejected', 'active', 'paid_off'];

    public function __construct(
        protected SavingService $savingService
    ) {}

    /**
     * Daftar pinjaman terpaginasi dengan pencarian dan filter status.
     */
    public function getPaginatedLoans(string $search = '', string $status = '', ?Member $memberScope = null, int $perPage = 10): LengthAwarePaginator
    {
        $this->syncOverdueInstallments();

        $cleanSearch = trim($search);

        return Loan::query()
            ->with(['member.user', 'approver'])
            ->withCount([
                'installments',
                'installments as paid_installments_count' => fn ($q) => $q->where('status', 'paid'),
                'installments as overdue_installments_count' => fn ($q) => $q->where('status', 'overdue'),
            ])
            ->when($memberScope !== null, fn ($q) => $q->where('member_id', $memberScope->id))
            ->when($cleanSearch !== '', function ($q) use ($cleanSearch): void {
                $like = "%{$cleanSearch}%";
                $q->where(function ($sub) use ($like): void {
                    $sub->where('loan_code', 'like', $like)
                        ->orWhere('purpose', 'like', $like)
                        ->orWhereHas('member', function ($mq) use ($like): void {
                            $mq->where('member_code', 'like', $like)
                                ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', $like));
                        });
                });
            })
            ->when($status !== '' && in_array($status, self::VALID_STATUSES, true), fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'active' THEN 1 ELSE 2 END")
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * Ringkasan jumlah pinjaman berdasarkan status untuk strip metrik.
     *
     * @return array{pending: int, active: int, paid_off: int, rejected: int, outstanding_principal: float}
     */
    public function getStatusSummary(?Member $memberScope = null): array
    {
        $counts = Loan::query()
            ->when($memberScope !== null, fn ($q) => $q->where('member_id', $memberScope->id))
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $outstandingPrincipal = (float) LoanInstallment::query()
            ->where('status', '!=', 'paid')
            ->whereHas('loan', function ($q) use ($memberScope): void {
                $q->where('status', 'active')
                    ->when($memberScope !== null, fn ($mq) => $mq->where('member_id', $memberScope->id));
            })
            ->sum('principal_amount');

        return [
            'pending' => (int) ($counts['pending'] ?? 0),
            'active' => (int) ($counts['active'] ?? 0),
            'paid_off' => (int) ($counts['paid_off'] ?? 0),
            'rejected' => (int) ($counts['rejected'] ?? 0),
            'outstanding_principal' => round($outstandingPrincipal, 2),
        ];
    }

    /**
     * Ambil detail pinjaman beserta seluruh jadwal angsuran terurut.
     */
    public function getLoanWithDetails(int $loanId, ?Member $memberScope = null): Loan
    {
        $loan = Loan::query()
            ->with([
                'member.user',
                'approver',
                'installments' => fn ($q) => $q->with('payer')->orderBy('installment_number'),
            ])
            ->when($memberScope !== null, fn ($q) => $q->where('member_id', $memberScope->id))
            ->findOrFail($loanId);

        if ($loan->status === 'active') {
            $this->syncOverdueInstallments($loan);
            $loan->load(['installments' => fn ($q) => $q->with('payer')->orderBy('installment_number')]);
        }

        return $loan;
    }

    /**
     * Hitung batas maksimal plafon pinjaman anggota (total simpanan aktif × faktor plafon di settings).
     */
    public function getMaxPlafon(Member $member): float
    {
        $totalSavings = $this->savingService->getTotalBalance($member);
        $multiplier = (float) Setting::getValue('maks_plafon_kali_simpanan', 3);

        return round($totalSavings * $multiplier, 2);
    }

    /**
     * Simulasi perhitungan pinjaman bunga flat beserta koreksi pembulatan pokok angsuran terakhir.
     *
     * @return array{
     *     amount: float,
     *     tenor_months: int,
     *     interest_rate: float,
     *     interest_type: string,
     *     monthly_principal: float,
     *     monthly_interest: float,
     *     monthly_installment: float,
     *     last_installment_principal: float,
     *     total_interest: float,
     *     total_payable: float
     * }
     */
    public function simulate(float $amount, int $tenorMonths, ?float $interestRate = null): array
    {
        $amount = round($amount, 2);

        if ($amount <= 0) {
            throw new DomainException('Nominal pinjaman harus lebih dari Rp 0.');
        }

        if ($tenorMonths < 1) {
            throw new DomainException('Tenor pinjaman minimal 1 bulan.');
        }

        $rate = $interestRate !== null
            ? round($interestRate, 2)
            : round((float) Setting::getValue('bunga_pinjaman_persen', 1.5), 2);

        if ($rate < 0) {
            throw new DomainException('Persentase bunga pinjaman tidak boleh negatif.');
        }

        $monthlyPrincipal = round($amount / $tenorMonths, 2);
        $monthlyInterest = round($amount * ($rate / 100), 2);
        $lastInstallmentPrincipal = round($amount - ($monthlyPrincipal * ($tenorMonths - 1)), 2);

        $totalInterest = round($monthlyInterest * $tenorMonths, 2);
        $totalPayable = round($amount + $totalInterest, 2);

        return [
            'amount' => $amount,
            'tenor_months' => $tenorMonths,
            'interest_rate' => $rate,
            'interest_type' => 'flat',
            'monthly_principal' => $monthlyPrincipal,
            'monthly_interest' => $monthlyInterest,
            'monthly_installment' => round($monthlyPrincipal + $monthlyInterest, 2),
            'last_installment_principal' => $lastInstallmentPrincipal,
            'total_interest' => $totalInterest,
            'total_payable' => $totalPayable,
        ];
    }

    /**
     * Ajukan pinjaman baru (status awal: pending) dengan snapshot suku bunga & angsuran.
     */
    public function apply(Member $member, array $data, int $actorUserId): Loan
    {
        $amount = round((float) ($data['amount'] ?? 0), 2);
        $tenorMonths = (int) ($data['tenor_months'] ?? 0);
        $purpose = isset($data['purpose']) ? trim((string) $data['purpose']) : null;
        $appliedAt = isset($data['applied_at'])
            ? Carbon::parse($data['applied_at'])
            : now();

        // Validasi dasar angka & hitung snapshot bunga flat
        $simulation = $this->simulate($amount, $tenorMonths);

        return DB::transaction(function () use ($member, $simulation, $purpose, $appliedAt, $actorUserId) {
            // Kunci baris anggota untuk mencegah pengajuan ganda bersamaan (race condition)
            $lockedMember = Member::query()
                ->with('user')
                ->whereKey($member->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedMember->status !== 'active') {
                throw new DomainException('Hanya anggota berstatus aktif yang dapat mengajukan pinjaman.');
            }

            $hasOngoingLoan = Loan::query()
                ->where('member_id', $lockedMember->id)
                ->whereIn('status', ['pending', 'approved', 'active'])
                ->lockForUpdate()
                ->exists();

            if ($hasOngoingLoan) {
                throw new DomainException('Pengajuan ditolak karena anggota masih memiliki pinjaman yang sedang diproses atau aktif.');
            }

            $totalSavings = $this->savingService->getTotalBalance($lockedMember);
            if ($totalSavings <= 0) {
                throw new DomainException('Anggota belum memiliki saldo simpanan aktif sehingga belum memenuhi syarat mengajukan pinjaman.');
            }

            $maxPlafon = $this->getMaxPlafon($lockedMember);
            if ($simulation['amount'] > $maxPlafon) {
                throw new DomainException(
                    'Nominal pengajuan melebihi batas maksimal plafon pinjaman Anda sebesar Rp '
                    . number_format($maxPlafon, 0, ',', '.') . '.'
                );
            }

            $loanCode = $this->generateLoanCode($appliedAt);

            $loan = Loan::create([
                'loan_code' => $loanCode,
                'member_id' => $lockedMember->id,
                'amount' => $simulation['amount'],
                'tenor_months' => $simulation['tenor_months'],
                'interest_rate' => $simulation['interest_rate'],
                'interest_type' => $simulation['interest_type'],
                'monthly_principal' => $simulation['monthly_principal'],
                'monthly_interest' => $simulation['monthly_interest'],
                'total_payable' => $simulation['total_payable'],
                'status' => 'pending',
                'purpose' => $purpose !== '' ? $purpose : null,
                'applied_at' => $appliedAt->toDateString(),
            ]);

            $memberName = $lockedMember->user?->name ?? $lockedMember->member_code;

            ActivityLog::record(
                'loan.apply',
                "Pengajuan pinjaman {$loan->loan_code} oleh {$memberName} ({$lockedMember->member_code}) sebesar Rp "
                . number_format($simulation['amount'], 0, ',', '.')
                . " dengan tenor {$simulation['tenor_months']} bulan (diajukan oleh user #{$actorUserId})."
            );

            return $loan->refresh();
        });
    }

    /**
     * Setujui & cairkan pinjaman (status menjadi active), generate jadwal angsuran, dan catat kas keluar.
     */
    public function approve(Loan $loan, int $approverUserId, ?string $disbursementDate = null): Loan
    {
        $approver = $this->resolveApprover($approverUserId);

        $approvedAt = $disbursementDate !== null
            ? Carbon::parse($disbursementDate)
            : now();

        return DB::transaction(function () use ($loan, $approver, $approvedAt) {
            // Urutan lock konsisten: Member -> Loan
            $lockedMember = Member::query()
                ->with('user')
                ->whereKey($loan->member_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedLoan = Loan::query()
                ->whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLoan->status !== 'pending') {
                throw new DomainException('Hanya pengajuan pinjaman berstatus menunggu persetujuan (pending) yang dapat disetujui.');
            }

            if ($lockedMember->status !== 'active') {
                throw new DomainException('Pinjaman tidak dapat disetujui karena status anggota sudah tidak aktif.');
            }

            $hasAnotherActiveLoan = Loan::query()
                ->where('member_id', $lockedMember->id)
                ->where('id', '!=', $lockedLoan->id)
                ->whereIn('status', ['approved', 'active'])
                ->lockForUpdate()
                ->exists();

            if ($hasAnotherActiveLoan) {
                throw new DomainException('Anggota masih memiliki pinjaman lain yang aktif.');
            }

            $lockedLoan->update([
                'status' => 'active',
                'approved_at' => $approvedAt,
                'approved_by' => $approver->id,
                'rejection_reason' => null,
            ]);

            // Generate jadwal angsuran 1 s.d. tenor_months dengan koreksi selisih pembulatan pokok pada angsuran terakhir
            $tenor = (int) $lockedLoan->tenor_months;
            $loanAmount = (float) $lockedLoan->amount;
            $monthlyPrincipal = (float) $lockedLoan->monthly_principal;
            $monthlyInterest = (float) $lockedLoan->monthly_interest;

            for ($i = 1; $i <= $tenor; $i++) {
                $principalAmount = $i === $tenor
                    ? round($loanAmount - ($monthlyPrincipal * ($tenor - 1)), 2)
                    : $monthlyPrincipal;

                LoanInstallment::create([
                    'loan_id' => $lockedLoan->id,
                    'installment_number' => $i,
                    'due_date' => $approvedAt->copy()->addMonthsNoOverflow($i)->toDateString(),
                    'principal_amount' => $principalAmount,
                    'interest_amount' => $monthlyInterest,
                    'penalty_amount' => 0,
                    'total_paid' => 0,
                    'status' => 'unpaid',
                ]);
            }

            $memberName = $lockedMember->user?->name ?? $lockedMember->member_code;

            CashFlow::create([
                'transaction_date' => $approvedAt->toDateString(),
                'type' => 'out',
                'category' => 'pencairan_pinjaman',
                'amount' => $loanAmount,
                'reference_type' => Loan::class,
                'reference_id' => $lockedLoan->id,
                'description' => "Pencairan Pinjaman {$lockedLoan->loan_code} - {$memberName} ({$lockedMember->member_code})",
                'is_void' => false,
                'created_by' => $approver->id,
            ]);

            ActivityLog::record(
                'loan.approve',
                "Menyetujui & mencairkan pinjaman {$lockedLoan->loan_code} untuk {$memberName} sebesar Rp "
                . number_format($loanAmount, 0, ',', '.')
                . " ({$tenor}x angsuran) oleh {$approver->name}."
            );

            return $lockedLoan->refresh()->load('installments');
        });
    }

    /**
     * Tolak pengajuan pinjaman berstatus pending dengan alasan wajib.
     */
    public function reject(Loan $loan, string $reason, int $approverUserId): Loan
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new DomainException('Alasan penolakan pinjaman wajib diisi.');
        }

        $approver = $this->resolveApprover($approverUserId);

        return DB::transaction(function () use ($loan, $cleanReason, $approver) {
            $lockedMember = Member::query()
                ->with('user')
                ->whereKey($loan->member_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedLoan = Loan::query()
                ->whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLoan->status !== 'pending') {
                throw new DomainException('Hanya pengajuan pinjaman berstatus pending yang dapat ditolak.');
            }

            $lockedLoan->update([
                'status' => 'rejected',
                'approved_at' => now(),
                'approved_by' => $approver->id,
                'rejection_reason' => $cleanReason,
            ]);

            $memberName = $lockedMember->user?->name ?? $lockedMember->member_code;

            ActivityLog::record(
                'loan.reject',
                "Menolak pinjaman {$lockedLoan->loan_code} milik {$memberName} oleh {$approver->name}. Alasan: {$cleanReason}"
            );

            return $lockedLoan->refresh();
        });
    }

    /**
     * Hitung rincian denda keterlambatan dan total yang harus dibayar pada tanggal pembayaran tertentu.
     *
     * @return array{
     *     late_days: int,
     *     daily_penalty_rate: float,
     *     base_amount: float,
     *     penalty_amount: float,
     *     total_payable: float
     * }
     */
    public function calculatePenalty(LoanInstallment $installment, Carbon|string|null $paymentDate = null): array
    {
        $payDate = $paymentDate !== null
            ? Carbon::parse($paymentDate)->startOfDay()
            : now()->startOfDay();

        $dueDate = Carbon::parse($installment->due_date)->startOfDay();
        $lateDays = $payDate->gt($dueDate) ? (int) $dueDate->diffInDays($payDate) : 0;

        $dailyPenaltyRate = round((float) Setting::getValue('denda_harian_persen', 0.2), 2);
        $baseAmount = round((float) $installment->principal_amount + (float) $installment->interest_amount, 2);

        $penaltyAmount = $lateDays > 0
            ? round($baseAmount * ($dailyPenaltyRate / 100) * $lateDays, 2)
            : 0.0;

        return [
            'late_days' => $lateDays,
            'daily_penalty_rate' => $dailyPenaltyRate,
            'base_amount' => $baseAmount,
            'penalty_amount' => $penaltyAmount,
            'total_payable' => round($baseAmount + $penaltyAmount, 2),
        ];
    }

    /**
     * Catat pembayaran angsuran secara berurutan, hitung denda otomatis, catat kas masuk,
     * dan ubah status pinjaman menjadi paid_off jika seluruh angsuran telah lunas.
     */
    public function payInstallment(LoanInstallment $installment, int $actorUserId, ?string $paymentDate = null): LoanInstallment
    {
        $paidAt = $paymentDate !== null
            ? Carbon::parse($paymentDate)
            : now();

        return DB::transaction(function () use ($installment, $actorUserId, $paidAt) {
            // Urutan lock konsisten: Loan -> LoanInstallment
            $lockedLoan = Loan::query()
                ->with('member.user')
                ->whereKey($installment->loan_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedInstallment = LoanInstallment::query()
                ->whereKey($installment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLoan->status !== 'active') {
                throw new DomainException('Pembayaran angsuran hanya dapat dilakukan untuk pinjaman berstatus aktif.');
            }

            if ($lockedInstallment->status === 'paid') {
                throw new DomainException("Angsuran ke-{$lockedInstallment->installment_number} sudah dibayar sebelumnya.");
            }

            $hasEarlierUnpaid = LoanInstallment::query()
                ->where('loan_id', $lockedLoan->id)
                ->where('installment_number', '<', $lockedInstallment->installment_number)
                ->where('status', '!=', 'paid')
                ->exists();

            if ($hasEarlierUnpaid) {
                throw new DomainException('Harap melunasi angsuran sebelumnya secara berurutan terlebih dahulu.');
            }

            $penaltyInfo = $this->calculatePenalty($lockedInstallment, $paidAt);

            $lockedInstallment->update([
                'penalty_amount' => $penaltyInfo['penalty_amount'],
                'total_paid' => $penaltyInfo['total_payable'],
                'status' => 'paid',
                'paid_at' => $paidAt,
                'paid_by' => $actorUserId,
            ]);

            $member = $lockedLoan->member;
            $memberName = $member?->user?->name ?? $member?->member_code ?? "Member #{$lockedLoan->member_id}";

            $penaltyNote = $penaltyInfo['penalty_amount'] > 0
                ? " (termasuk denda {$penaltyInfo['late_days']} hari: Rp " . number_format($penaltyInfo['penalty_amount'], 0, ',', '.') . ')'
                : '';

            CashFlow::create([
                'transaction_date' => $paidAt->toDateString(),
                'type' => 'in',
                'category' => 'angsuran',
                'amount' => $penaltyInfo['total_payable'],
                'reference_type' => LoanInstallment::class,
                'reference_id' => $lockedInstallment->id,
                'description' => "Angsuran ke-{$lockedInstallment->installment_number} Pinjaman {$lockedLoan->loan_code} - {$memberName}{$penaltyNote}",
                'is_void' => false,
                'created_by' => $actorUserId,
            ]);

            $remainingUnpaid = LoanInstallment::query()
                ->where('loan_id', $lockedLoan->id)
                ->where('status', '!=', 'paid')
                ->count();

            $paidOffNote = '';
            if ($remainingUnpaid === 0) {
                $lockedLoan->update(['status' => 'paid_off']);
                $paidOffNote = ' — Pinjaman dinyatakan LUNAS.';
            }

            ActivityLog::record(
                'loan.pay_installment',
                "Pembayaran angsuran ke-{$lockedInstallment->installment_number} pinjaman {$lockedLoan->loan_code} ({$memberName}) sebesar Rp "
                . number_format($penaltyInfo['total_payable'], 0, ',', '.')
                . "{$penaltyNote}{$paidOffNote}"
            );

            return $lockedInstallment->refresh();
        });
    }

    /**
     * Perbarui status angsuran 'unpaid' yang sudah melewati tanggal jatuh tempo menjadi 'overdue'.
     */
    public function syncOverdueInstallments(?Loan $loan = null): int
    {
        $query = LoanInstallment::query()
            ->where('status', 'unpaid')
            ->whereDate('due_date', '<', now()->toDateString())
            ->whereHas('loan', fn ($q) => $q->where('status', 'active'));

        if ($loan !== null) {
            $query->where('loan_id', $loan->id);
        }

        return $query->update(['status' => 'overdue']);
    }

    /**
     * Generate kode pinjaman unik berformat PINJ-YYYY-0001 dengan row locking untuk mencegah duplikasi.
     */
    protected function generateLoanCode(Carbon $date): string
    {
        $year = $date->format('Y');
        $prefix = "PINJ-{$year}-";

        $lastLoan = Loan::query()
            ->where('loan_code', 'like', "{$prefix}%")
            ->orderByDesc('loan_code')
            ->lockForUpdate()
            ->first();

        $nextNumber = 1;
        if ($lastLoan !== null) {
            $lastSequence = (int) substr($lastLoan->loan_code, strlen($prefix));
            $nextNumber = $lastSequence + 1;
        }

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Pastikan user yang menyetujui/menolak aktif dan memiliki role yang diizinkan.
     */
    protected function resolveApprover(int $approverUserId): User
    {
        $approver = User::query()->findOrFail($approverUserId);

        if (! $approver->is_active) {
            throw new DomainException('Akun pengurus yang memproses persetujuan sedang tidak aktif.');
        }

        if (! in_array($approver->role, self::APPROVER_ROLES, true)) {
            throw new DomainException('Anda tidak memiliki kewenangan untuk menyetujui atau menolak pinjaman.');
        }

        return $approver;
    }
}
