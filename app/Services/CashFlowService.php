<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\CashFlow;
use Carbon\Carbon;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CashFlowService
{
    public const VALID_TYPES = ['in', 'out'];
    public const VALID_CATEGORIES = ['simpanan', 'pencairan_pinjaman', 'angsuran', 'operasional'];

    public function getPaginatedList(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->buildFilteredQuery($filters)
            ->with('creator')
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * Ringkasan arus kas sesuai filter + saldo kas keseluruhan koperasi.
     *
     * @return array{total_in: float, total_out: float, net_filtered: float, overall_balance: float}
     */
    public function getSummary(array $filters = []): array
    {
        $filteredActive = $this->buildFilteredQuery($filters)->where('is_void', false);

        $totalIn = (float) (clone $filteredActive)->where('type', 'in')->sum('amount');
        $totalOut = (float) (clone $filteredActive)->where('type', 'out')->sum('amount');

        $overallIn = (float) CashFlow::query()->where('is_void', false)->where('type', 'in')->sum('amount');
        $overallOut = (float) CashFlow::query()->where('is_void', false)->where('type', 'out')->sum('amount');

        return [
            'total_in' => round($totalIn, 2),
            'total_out' => round($totalOut, 2),
            'net_filtered' => round($totalIn - $totalOut, 2),
            'overall_balance' => round($overallIn - $overallOut, 2),
        ];
    }

    /**
     * Catat transaksi kas operasional manual (misal: biaya ATK, listrik, hibah/pendapatan lain).
     */
    public function recordManual(array $data, int $actorUserId): CashFlow
    {
        $type = (string) ($data['type'] ?? '');
        if (! in_array($type, self::VALID_TYPES, true)) {
            throw new DomainException('Jenis arus kas harus masuk (in) atau keluar (out).');
        }

        $amount = round((float) ($data['amount'] ?? 0), 2);
        if ($amount <= 0) {
            throw new DomainException('Nominal transaksi kas harus lebih dari Rp 0.');
        }

        $description = trim((string) ($data['description'] ?? ''));
        if ($description === '') {
            throw new DomainException('Keterangan transaksi kas wajib diisi.');
        }

        $transactionDate = isset($data['transaction_date'])
            ? Carbon::parse($data['transaction_date'])->toDateString()
            : now()->toDateString();

        return DB::transaction(function () use ($type, $amount, $description, $transactionDate, $actorUserId): CashFlow {
            $flow = CashFlow::create([
                'transaction_date' => $transactionDate,
                'type' => $type,
                'category' => 'operasional',
                'amount' => $amount,
                'reference_type' => null,
                'reference_id' => null,
                'description' => $description,
                'is_void' => false,
                'created_by' => $actorUserId,
            ]);

            $directionLabel = $type === 'in' ? 'Kas Masuk Operasional' : 'Kas Keluar Operasional';

            ActivityLog::record(
                'cash_flow.create',
                "Mencatat {$directionLabel} sebesar Rp " . number_format($amount, 0, ',', '.') . ": {$description}."
            );

            return $flow;
        });
    }

    /**
     * Batalkan (void) entri buku kas operasional manual.
     * Entri otomatis dari simpanan/pinjaman tidak boleh di-void langsung dari sini.
     */
    public function voidManual(CashFlow $cashFlow, int $actorUserId): CashFlow
    {
        return DB::transaction(function () use ($cashFlow, $actorUserId): CashFlow {
            $locked = CashFlow::query()->whereKey($cashFlow->id)->lockForUpdate()->firstOrFail();

            if ($locked->reference_type !== null) {
                throw new DomainException(
                    'Entri kas otomatis dari transaksi simpanan/pinjaman tidak dapat dibatalkan langsung dari Buku Kas.'
                );
            }

            if ($locked->is_void) {
                throw new DomainException('Entri buku kas ini sudah berstatus void.');
            }

            $locked->update(['is_void' => true]);

            ActivityLog::record(
                'cash_flow.void',
                "Void entri buku kas manual #{$locked->id} ({$locked->type}, Rp "
                . number_format((float) $locked->amount, 0, ',', '.')
                . " — {$locked->description}) oleh user #{$actorUserId}."
            );

            return $locked->refresh();
        });
    }

    protected function buildFilteredQuery(array $filters): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $type = (string) ($filters['type'] ?? '');
        $category = (string) ($filters['category'] ?? '');
        $month = (string) ($filters['month'] ?? '');
        $year = (string) ($filters['year'] ?? '');
        $voidStatus = (string) ($filters['void_status'] ?? 'all');

        return CashFlow::query()
            ->when($search !== '', fn ($q) => $q->where('description', 'like', "%{$search}%"))
            ->when($type !== '' && in_array($type, self::VALID_TYPES, true), fn ($q) => $q->where('type', $type))
            ->when($category !== '' && in_array($category, self::VALID_CATEGORIES, true), fn ($q) => $q->where('category', $category))
            ->when($month !== '' && ctype_digit($month), fn ($q) => $q->whereMonth('transaction_date', (int) $month))
            ->when($year !== '' && ctype_digit($year), fn ($q) => $q->whereYear('transaction_date', (int) $year))
            ->when($voidStatus === 'active', fn ($q) => $q->where('is_void', false))
            ->when($voidStatus === 'void', fn ($q) => $q->where('is_void', true));
    }
}
