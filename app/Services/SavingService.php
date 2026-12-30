<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\CashFlow;
use App\Models\Member;
use App\Models\SavingTransaction;
use App\Models\Setting;
use Carbon\Carbon;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SavingService
{
    public const VALID_TYPES = ['pokok', 'wajib', 'sukarela'];

    /**
     * Ambil daftar transaksi simpanan terpaginasi dengan filter pencarian, jenis, arah, periode, dan status void.
     */
    public function getPaginatedTransactions(array $filters = [], ?Member $memberScope = null, int $perPage = 12): LengthAwarePaginator
    {
        return $this->buildFilteredQuery($filters, $memberScope)
            ->with(['member.user', 'creator'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * Ringkasan nominal setoran/penarikan aktif (non-void) sesuai filter yang sedang aktif.
     *
     * @return array{total_in: float, total_out: float, net: float, count: int}
     */
    public function getFilteredSummary(array $filters = [], ?Member $memberScope = null): array
    {
        $base = $this->buildFilteredQuery($filters, $memberScope)
            ->where('is_void', false);

        $totalIn = (float) (clone $base)->where('direction', 'in')->sum('amount');
        $totalOut = (float) (clone $base)->where('direction', 'out')->sum('amount');
        $count = (clone $base)->count();

        return [
            'total_in' => round($totalIn, 2),
            'total_out' => round($totalOut, 2),
            'net' => round($totalIn - $totalOut, 2),
            'count' => $count,
        ];
    }

    /**
     * Daftar anggota aktif untuk pilihan dropdown transaksi simpanan.
     */
    public function getActiveMembersForSelect(): Collection
    {
        return Member::query()
            ->with('user')
            ->where('status', 'active')
            ->orderBy('member_code')
            ->get();
    }

    protected function buildFilteredQuery(array $filters, ?Member $memberScope): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $type = (string) ($filters['type'] ?? '');
        $direction = (string) ($filters['direction'] ?? '');
        $month = (string) ($filters['month'] ?? '');
        $year = (string) ($filters['year'] ?? '');
        $voidStatus = (string) ($filters['void_status'] ?? 'all');

        return SavingTransaction::query()
            ->when($memberScope !== null, fn ($q) => $q->where('member_id', $memberScope->id))
            ->when($search !== '', function ($q) use ($search): void {
                $like = "%{$search}%";
                $q->where(function ($sub) use ($like): void {
                    $sub->where('notes', 'like', $like)
                        ->orWhereHas('member', function ($mq) use ($like): void {
                            $mq->where('member_code', 'like', $like)
                                ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', $like));
                        });
                });
            })
            ->when($type !== '' && in_array($type, self::VALID_TYPES, true), fn ($q) => $q->where('type', $type))
            ->when($direction !== '' && in_array($direction, ['in', 'out'], true), fn ($q) => $q->where('direction', $direction))
            ->when($month !== '' && ctype_digit($month), fn ($q) => $q->whereMonth('transaction_date', (int) $month))
            ->when($year !== '' && ctype_digit($year), fn ($q) => $q->whereYear('transaction_date', (int) $year))
            ->when($voidStatus === 'active', fn ($q) => $q->where('is_void', false))
            ->when($voidStatus === 'void', fn ($q) => $q->where('is_void', true));
    }

    /**
     * Hitung saldo aktif anggota untuk satu jenis simpanan (pokok/wajib/sukarela).
     */
    public function getBalanceByType(Member $member, string $type): float
    {
        $this->ensureValidType($type);

        $totalIn = (float) SavingTransaction::query()
            ->where('member_id', $member->id)
            ->where('type', $type)
            ->where('direction', 'in')
            ->where('is_void', false)
            ->sum('amount');

        $totalOut = (float) SavingTransaction::query()
            ->where('member_id', $member->id)
            ->where('type', $type)
            ->where('direction', 'out')
            ->where('is_void', false)
            ->sum('amount');

        return round($totalIn - $totalOut, 2);
    }

    /**
     * Hitung total seluruh saldo simpanan aktif anggota (pokok + wajib + sukarela).
     */
    public function getTotalBalance(Member $member): float
    {
        return round(
            $this->getBalanceByType($member, 'pokok')
            + $this->getBalanceByType($member, 'wajib')
            + $this->getBalanceByType($member, 'sukarela'),
            2
        );
    }

    /**
     * Ringkasan saldo per jenis simpanan dan totalnya.
     *
     * @return array{pokok: float, wajib: float, sukarela: float, total: float}
     */
    public function getBalancesSummary(Member $member): array
    {
        $pokok = $this->getBalanceByType($member, 'pokok');
        $wajib = $this->getBalanceByType($member, 'wajib');
        $sukarela = $this->getBalanceByType($member, 'sukarela');

        return [
            'pokok' => $pokok,
            'wajib' => $wajib,
            'sukarela' => $sukarela,
            'total' => round($pokok + $wajib + $sukarela, 2),
        ];
    }

    /**
     * Catat setoran simpanan (pokok, wajib, atau sukarela) secara atomik.
     */
    public function deposit(Member $member, array $data, int $actorUserId): SavingTransaction
    {
        $type = (string) ($data['type'] ?? '');
        $this->ensureValidType($type);

        $transactionDate = isset($data['transaction_date'])
            ? Carbon::parse($data['transaction_date'])->toDateString()
            : now()->toDateString();

        $amount = $this->resolveDepositAmount($type, $data['amount'] ?? null);

        if ($amount <= 0) {
            throw new DomainException('Nominal setoran simpanan harus lebih dari Rp 0.');
        }

        $periodMonth = null;
        $periodYear = null;

        if ($type === 'wajib') {
            $parsedDate = Carbon::parse($transactionDate);
            $periodMonth = (int) ($data['period_month'] ?? $parsedDate->month);
            $periodYear = (int) ($data['period_year'] ?? $parsedDate->year);

            if ($periodMonth < 1 || $periodMonth > 12) {
                throw new DomainException('Bulan periode simpanan wajib tidak valid (harus 1-12).');
            }
        }

        return DB::transaction(function () use ($member, $type, $amount, $transactionDate, $periodMonth, $periodYear, $data, $actorUserId) {
            $lockedMember = Member::query()
                ->with('user')
                ->whereKey($member->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedMember->status !== 'active') {
                throw new DomainException('Hanya anggota berstatus aktif yang dapat melakukan setoran simpanan.');
            }

            if ($type === 'pokok') {
                $alreadyPaidPokok = SavingTransaction::query()
                    ->where('member_id', $lockedMember->id)
                    ->where('type', 'pokok')
                    ->where('direction', 'in')
                    ->where('is_void', false)
                    ->exists();

                if ($alreadyPaidPokok) {
                    throw new DomainException('Simpanan pokok hanya boleh disetor 1 kali aktif per anggota.');
                }
            }

            if ($type === 'wajib') {
                $alreadyPaidPeriod = SavingTransaction::query()
                    ->where('member_id', $lockedMember->id)
                    ->where('type', 'wajib')
                    ->where('direction', 'in')
                    ->where('period_month', $periodMonth)
                    ->where('period_year', $periodYear)
                    ->where('is_void', false)
                    ->exists();

                if ($alreadyPaidPeriod) {
                    throw new DomainException("Simpanan wajib periode {$periodMonth}/{$periodYear} untuk anggota ini sudah tercatat.");
                }
            }

            $transaction = SavingTransaction::create([
                'member_id' => $lockedMember->id,
                'type' => $type,
                'direction' => 'in',
                'amount' => $amount,
                'balance_after' => 0,
                'transaction_date' => $transactionDate,
                'period_month' => $periodMonth,
                'period_year' => $periodYear,
                'notes' => $data['notes'] ?? null,
                'is_void' => false,
                'created_by' => $actorUserId,
            ]);

            $this->recalculateBalances($lockedMember);

            $memberName = $lockedMember->user?->name ?? $lockedMember->member_code;
            $typeLabel = ucfirst($type);

            CashFlow::create([
                'transaction_date' => $transactionDate,
                'type' => 'in',
                'category' => 'simpanan',
                'amount' => $amount,
                'reference_type' => SavingTransaction::class,
                'reference_id' => $transaction->id,
                'description' => "Setoran Simpanan {$typeLabel} - {$memberName} ({$lockedMember->member_code})",
                'is_void' => false,
                'created_by' => $actorUserId,
            ]);

            ActivityLog::record(
                'saving.deposit',
                "Setor simpanan {$type} sebesar Rp " . number_format($amount, 0, ',', '.') . " untuk {$memberName} ({$lockedMember->member_code})."
            );

            return $transaction->refresh();
        });
    }

    /**
     * Catat penarikan simpanan (hanya diizinkan untuk jenis sukarela).
     */
    public function withdraw(Member $member, array $data, int $actorUserId): SavingTransaction
    {
        $type = (string) ($data['type'] ?? 'sukarela');

        if ($type !== 'sukarela') {
            throw new DomainException('Penarikan hanya diizinkan untuk simpanan sukarela.');
        }

        $amount = round((float) ($data['amount'] ?? 0), 2);
        if ($amount <= 0) {
            throw new DomainException('Nominal penarikan harus lebih dari Rp 0.');
        }

        $transactionDate = isset($data['transaction_date'])
            ? Carbon::parse($data['transaction_date'])->toDateString()
            : now()->toDateString();

        return DB::transaction(function () use ($member, $amount, $transactionDate, $data, $actorUserId) {
            $lockedMember = Member::query()
                ->with('user')
                ->whereKey($member->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedMember->status !== 'active') {
                throw new DomainException('Hanya anggota berstatus aktif yang dapat melakukan penarikan simpanan.');
            }

            $sukarelaBalance = $this->getBalanceByType($lockedMember, 'sukarela');

            if ($amount > $sukarelaBalance) {
                throw new DomainException(
                    'Saldo simpanan sukarela tidak mencukupi. Saldo tersedia: Rp '
                    . number_format($sukarelaBalance, 0, ',', '.') . '.'
                );
            }

            $transaction = SavingTransaction::create([
                'member_id' => $lockedMember->id,
                'type' => 'sukarela',
                'direction' => 'out',
                'amount' => $amount,
                'balance_after' => 0,
                'transaction_date' => $transactionDate,
                'notes' => $data['notes'] ?? null,
                'is_void' => false,
                'created_by' => $actorUserId,
            ]);

            $this->recalculateBalances($lockedMember);

            $memberName = $lockedMember->user?->name ?? $lockedMember->member_code;

            CashFlow::create([
                'transaction_date' => $transactionDate,
                'type' => 'out',
                'category' => 'simpanan',
                'amount' => $amount,
                'reference_type' => SavingTransaction::class,
                'reference_id' => $transaction->id,
                'description' => "Penarikan Simpanan Sukarela - {$memberName} ({$lockedMember->member_code})",
                'is_void' => false,
                'created_by' => $actorUserId,
            ]);

            ActivityLog::record(
                'saving.withdraw',
                "Tarik simpanan sukarela sebesar Rp " . number_format($amount, 0, ',', '.') . " untuk {$memberName} ({$lockedMember->member_code})."
            );

            return $transaction->refresh();
        });
    }

    /**
     * Batalkan (void) transaksi simpanan beserta buku kas terkait, lalu hitung ulang saldo berjalan.
     */
    public function void(SavingTransaction $transaction, string $reason, int $actorUserId): SavingTransaction
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new DomainException('Alasan pembatalan (void) transaksi wajib diisi.');
        }

        return DB::transaction(function () use ($transaction, $cleanReason, $actorUserId) {
            // Kunci Member lebih dulu sebelum transaksi agar urutan lock selalu konsisten (anti-deadlock).
            $lockedMember = Member::query()
                ->with('user')
                ->whereKey($transaction->member_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedTransaction = SavingTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransaction->is_void) {
                throw new DomainException('Transaksi simpanan ini sudah pernah dibatalkan (void).');
            }

            $lockedTransaction->update([
                'is_void' => true,
                'void_reason' => $cleanReason,
            ]);

            CashFlow::query()
                ->where('reference_type', SavingTransaction::class)
                ->where('reference_id', $lockedTransaction->id)
                ->where('is_void', false)
                ->update(['is_void' => true]);

            $this->recalculateBalances($lockedMember);

            $memberName = $lockedMember->user?->name ?? $lockedMember->member_code;

            ActivityLog::record(
                'saving.void',
                "Void transaksi simpanan #{$lockedTransaction->id} ({$lockedTransaction->type}, Rp "
                . number_format((float) $lockedTransaction->amount, 0, ',', '.')
                . ") milik {$memberName} oleh user #{$actorUserId}. Alasan: {$cleanReason}"
            );

            return $lockedTransaction->refresh();
        });
    }

    /**
     * Hitung ulang balance_after seluruh transaksi aktif milik anggota secara kronologis.
     * Menjamin konsistensi buku mutasi meskipun ada transaksi backdate atau void.
     */
    protected function recalculateBalances(Member $lockedMember): void
    {
        $activeTransactions = SavingTransaction::query()
            ->where('member_id', $lockedMember->id)
            ->where('is_void', false)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $runningTotal = 0.0;
        $runningSukarela = 0.0;

        foreach ($activeTransactions as $tx) {
            $amount = (float) $tx->amount;
            $delta = $tx->direction === 'in' ? $amount : -$amount;

            $runningTotal = round($runningTotal + $delta, 2);

            if ($tx->type === 'sukarela') {
                $runningSukarela = round($runningSukarela + $delta, 2);
                if ($runningSukarela < 0) {
                    throw new DomainException(
                        'Operasi tidak dapat diproses karena menyebabkan saldo simpanan sukarela menjadi negatif pada riwayat transaksi.'
                    );
                }
            }

            if ((float) $tx->balance_after !== $runningTotal) {
                $tx->update(['balance_after' => $runningTotal]);
            }
        }
    }

    protected function resolveDepositAmount(string $type, mixed $rawAmount): float
    {
        if ($rawAmount !== null && $rawAmount !== '') {
            return round((float) $rawAmount, 2);
        }

        return match ($type) {
            'pokok' => round((float) Setting::getValue('simpanan_pokok', 100000), 2),
            'wajib' => round((float) Setting::getValue('simpanan_wajib', 25000), 2),
            default => 0.0,
        };
    }

    protected function ensureValidType(string $type): void
    {
        if (! in_array($type, self::VALID_TYPES, true)) {
            throw new DomainException('Jenis simpanan tidak valid. Pilihan yang tersedia: pokok, wajib, atau sukarela.');
        }
    }
}
