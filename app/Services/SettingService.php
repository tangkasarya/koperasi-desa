<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Setting;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SettingService
{
    public function getAllOrdered(): Collection
    {
        return Setting::query()->orderBy('id')->get();
    }

    /**
     * Perbarui parameter pengaturan koperasi secara atomik dan catat perubahan ke ActivityLog.
     *
     * @param  array<string, string|int|float>  $values
     */
    public function updateBatch(array $values): int
    {
        if (isset($values['shu_jasa_modal_persen'], $values['shu_jasa_usaha_persen'])) {
            $totalShu = (float) $values['shu_jasa_modal_persen'] + (float) $values['shu_jasa_usaha_persen'];
            if ($totalShu > 100) {
                throw new DomainException('Total persentase alokasi SHU Jasa Modal + Jasa Usaha tidak boleh melebihi 100%.');
            }
        }

        return DB::transaction(function () use ($values): int {
            $changes = [];

            foreach ($values as $key => $newValue) {
                $setting = Setting::query()->where('key', $key)->lockForUpdate()->first();
                if (! $setting) {
                    continue;
                }

                $stringVal = trim((string) $newValue);
                if ($setting->value !== $stringVal) {
                    $changes[] = "{$setting->label}: '{$setting->value}' → '{$stringVal}'";
                    $setting->update(['value' => $stringVal]);
                }
            }

            if ($changes !== []) {
                ActivityLog::record(
                    'settings.update',
                    'Memperbarui pengaturan koperasi: ' . implode('; ', $changes)
                );
            }

            return count($changes);
        });
    }
}
