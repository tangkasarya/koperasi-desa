<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ActivityLogService
{
    public function getPaginatedLogs(string $search = '', string $modulePrefix = '', int $perPage = 20): LengthAwarePaginator
    {
        $cleanSearch = trim($search);

        return ActivityLog::query()
            ->with('user')
            ->when($cleanSearch !== '', function ($q) use ($cleanSearch): void {
                $like = "%{$cleanSearch}%";
                $q->where(function ($sub) use ($like): void {
                    $sub->where('action', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('ip_address', 'like', $like)
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', $like));
                });
            })
            ->when($modulePrefix !== '', fn ($q) => $q->where('action', 'like', "{$modulePrefix}%"))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }
}
