<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Loan;
use App\Models\Member;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class MemberService
{
    public const VALID_STATUSES = ['active', 'inactive', 'resigned'];

    /**
     * Ambil daftar anggota terpaginasi dengan pencarian dan filter status.
     */
    public function getPaginatedList(string $search = '', string $status = '', int $perPage = 10): LengthAwarePaginator
    {
        $cleanSearch = trim($search);

        return Member::query()
            ->with('user')
            ->when($cleanSearch !== '', function ($query) use ($cleanSearch): void {
                $like = "%{$cleanSearch}%";
                $query->where(function ($sub) use ($like): void {
                    $sub->where('member_code', 'like', $like)
                        ->orWhere('nik', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhereHas('user', function ($userQuery) use ($like): void {
                            $userQuery->where('name', 'like', $like)
                                ->orWhere('email', 'like', $like);
                        });
                });
            })
            ->when($status !== '' && in_array($status, self::VALID_STATUSES, true), function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * Ringkasan jumlah anggota per status untuk strip metrik.
     *
     * @return array{total: int, active: int, inactive: int, resigned: int}
     */
    public function getStatusSummary(): array
    {
        $counts = Member::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $active = (int) ($counts['active'] ?? 0);
        $inactive = (int) ($counts['inactive'] ?? 0);
        $resigned = (int) ($counts['resigned'] ?? 0);

        return [
            'total' => $active + $inactive + $resigned,
            'active' => $active,
            'inactive' => $inactive,
            'resigned' => $resigned,
        ];
    }

    /**
     * Daftarkan anggota baru sekaligus buat akun login user ber-role 'anggota' secara atomik.
     */
    public function create(array $data, ?UploadedFile $ktpPhoto = null): Member
    {
        $status = (string) ($data['status'] ?? 'active');
        $this->ensureValidStatus($status);

        $joinDate = isset($data['join_date'])
            ? Carbon::parse($data['join_date'])
            : now();

        $storedPhotoPath = null;

        try {
            return DB::transaction(function () use ($data, $status, $joinDate, $ktpPhoto, &$storedPhotoPath): Member {
                $memberCode = $this->generateMemberCode($joinDate);

                $user = User::create([
                    'name' => trim((string) $data['name']),
                    'email' => strtolower(trim((string) $data['email'])),
                    'password' => Hash::make((string) $data['password']),
                    'role' => 'anggota',
                    'is_active' => $status === 'active',
                ]);

                if ($ktpPhoto !== null) {
                    $storedPhotoPath = $ktpPhoto->store('ktp', 'public');
                }

                $member = Member::create([
                    'user_id' => $user->id,
                    'member_code' => $memberCode,
                    'nik' => trim((string) $data['nik']),
                    'phone' => isset($data['phone']) && trim((string) $data['phone']) !== '' ? trim((string) $data['phone']) : null,
                    'address' => isset($data['address']) && trim((string) $data['address']) !== '' ? trim((string) $data['address']) : null,
                    'ktp_photo' => $storedPhotoPath,
                    'join_date' => $joinDate->toDateString(),
                    'status' => $status,
                ]);

                ActivityLog::record(
                    'member.create',
                    "Menambahkan anggota baru {$user->name} ({$member->member_code}, NIK {$member->nik}) sekaligus akun login {$user->email}."
                );

                return $member->load('user');
            });
        } catch (\Throwable $e) {
            if ($storedPhotoPath !== null) {
                Storage::disk('public')->delete($storedPhotoPath);
            }

            throw $e;
        }
    }

    /**
     * Perbarui data profil anggota, akun user terkait, dan foto KTP bila diganti.
     */
    public function update(Member $member, array $data, ?UploadedFile $ktpPhoto = null): Member
    {
        $status = (string) ($data['status'] ?? $member->status);
        $this->ensureValidStatus($status);

        $joinDate = isset($data['join_date'])
            ? Carbon::parse($data['join_date'])
            : $member->join_date;

        $newPhotoPath = null;
        $oldPhotoPath = null;

        try {
            $updatedMember = DB::transaction(function () use ($member, $data, $status, $joinDate, $ktpPhoto, &$newPhotoPath, &$oldPhotoPath): Member {
                $lockedMember = Member::query()
                    ->with('user')
                    ->whereKey($member->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $user = $lockedMember->user;
                if ($user === null) {
                    throw new DomainException('Akun login untuk anggota ini tidak ditemukan.');
                }

                $userPayload = [
                    'name' => trim((string) $data['name']),
                    'email' => strtolower(trim((string) $data['email'])),
                    'is_active' => $status === 'active',
                ];

                if (! empty($data['password'])) {
                    $userPayload['password'] = Hash::make((string) $data['password']);
                }

                $user->update($userPayload);

                $memberPayload = [
                    'nik' => trim((string) $data['nik']),
                    'phone' => isset($data['phone']) && trim((string) $data['phone']) !== '' ? trim((string) $data['phone']) : null,
                    'address' => isset($data['address']) && trim((string) $data['address']) !== '' ? trim((string) $data['address']) : null,
                    'join_date' => $joinDate->toDateString(),
                    'status' => $status,
                ];

                if ($ktpPhoto !== null) {
                    $newPhotoPath = $ktpPhoto->store('ktp', 'public');
                    $oldPhotoPath = $lockedMember->ktp_photo;
                    $memberPayload['ktp_photo'] = $newPhotoPath;
                }

                $lockedMember->update($memberPayload);

                ActivityLog::record(
                    'member.update',
                    "Memperbarui data anggota {$user->name} ({$lockedMember->member_code}), status: {$status}."
                );

                return $lockedMember->refresh()->load('user');
            });
        } catch (\Throwable $e) {
            if ($newPhotoPath !== null) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $e;
        }

        // Hapus foto lama hanya setelah transaksi database benar-benar commit
        if ($oldPhotoPath !== null) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return $updatedMember;
    }

    /**
     * Aktifkan / nonaktifkan akses login akun anggota sekaligus sinkronkan status keanggotaan.
     */
    public function toggleActive(Member $member): Member
    {
        return DB::transaction(function () use ($member): Member {
            $lockedMember = Member::query()
                ->with('user')
                ->whereKey($member->id)
                ->lockForUpdate()
                ->firstOrFail();

            $user = $lockedMember->user;
            if ($user === null) {
                throw new DomainException('Akun login untuk anggota ini tidak ditemukan.');
            }

            if ($lockedMember->status === 'resigned') {
                throw new DomainException(
                    'Anggota berstatus mengundurkan diri tidak dapat diaktifkan lewat tombol cepat. Ubah status melalui form Edit.'
                );
            }

            $nextActive = ! (bool) $user->is_active;

            $user->update(['is_active' => $nextActive]);
            $lockedMember->update(['status' => $nextActive ? 'active' : 'inactive']);

            $label = $nextActive ? 'mengaktifkan' : 'menonaktifkan';

            ActivityLog::record(
                'member.toggle_active',
                "Admin {$label} akun anggota {$user->name} ({$lockedMember->member_code})."
            );

            return $lockedMember->refresh()->load('user');
        });
    }

    /**
     * Arsipkan anggota menggunakan SoftDeletes sekaligus nonaktifkan akun loginnya.
     */
    public function archive(Member $member): void
    {
        DB::transaction(function () use ($member): void {
            $lockedMember = Member::query()
                ->with('user')
                ->whereKey($member->id)
                ->lockForUpdate()
                ->firstOrFail();

            $hasOngoingLoan = Loan::query()
                ->where('member_id', $lockedMember->id)
                ->whereIn('status', ['pending', 'approved', 'active'])
                ->lockForUpdate()
                ->exists();

            if ($hasOngoingLoan) {
                throw new DomainException(
                    'Anggota tidak dapat diarsipkan karena masih memiliki pinjaman aktif atau pengajuan yang sedang diproses.'
                );
            }

            $memberName = $lockedMember->user?->name ?? $lockedMember->member_code;

            if ($lockedMember->user !== null) {
                $lockedMember->user->update(['is_active' => false]);
            }

            $lockedMember->update(['status' => 'resigned']);
            $lockedMember->delete();

            ActivityLog::record(
                'member.archive',
                "Mengarsipkan (soft delete) anggota {$memberName} ({$lockedMember->member_code}) dan menonaktifkan akses login."
            );
        });
    }

    /**
     * Generate kode anggota unik berformat KOP-YYYY-0001 termasuk memeriksa baris soft-deleted.
     */
    protected function generateMemberCode(Carbon $joinDate): string
    {
        $year = $joinDate->format('Y');
        $prefix = "KOP-{$year}-";

        $lastMember = Member::withTrashed()
            ->where('member_code', 'like', "{$prefix}%")
            ->orderByDesc('member_code')
            ->lockForUpdate()
            ->first();

        $nextNumber = 1;
        if ($lastMember !== null) {
            $lastSequence = (int) substr($lastMember->member_code, strlen($prefix));
            $nextNumber = $lastSequence + 1;
        }

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    protected function ensureValidStatus(string $status): void
    {
        if (! in_array($status, self::VALID_STATUSES, true)) {
            throw new DomainException('Status keanggotaan tidak valid.');
        }
    }
}
