<?php

namespace App\Livewire\Admin;

use App\Models\Member;
use App\Services\MemberService;
use App\Services\SavingService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Data Anggota')]
class MemberIndex extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';

    // State modal form (Tambah / Edit)
    public bool $showFormModal = false;
    public ?int $editingMemberId = null;
    public ?int $editingUserId = null;
    public ?string $existingKtpPhoto = null;

    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $nik = '';
    public string $phone = '';
    public string $address = '';
    public string $join_date = '';
    public string $status = 'active';
    public $ktp_photo = null;

    // State modal detail anggota
    public bool $showDetailModal = false;
    public ?Member $detailMember = null;
    public array $detailBalances = [
        'pokok' => 0.0,
        'wajib' => 0.0,
        'sukarela' => 0.0,
        'total' => 0.0,
    ];

    // State modal konfirmasi arsip (SoftDelete)
    public bool $showArchiveModal = false;
    public ?int $archivingMemberId = null;
    public string $archivingMemberName = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->join_date = now()->toDateString();
        $this->status = 'active';
        $this->showFormModal = true;
    }

    public function openEditModal(int $memberId): void
    {
        $this->resetForm();

        $member = Member::query()->with('user')->findOrFail($memberId);

        $this->editingMemberId = $member->id;
        $this->editingUserId = $member->user_id;
        $this->existingKtpPhoto = $member->ktp_photo;

        $this->name = $member->user?->name ?? '';
        $this->email = $member->user?->email ?? '';
        $this->nik = $member->nik;
        $this->phone = $member->phone ?? '';
        $this->address = $member->address ?? '';
        $this->join_date = $member->join_date?->toDateString() ?? now()->toDateString();
        $this->status = $member->status;

        $this->showFormModal = true;
    }

    public function openDetailModal(int $memberId, SavingService $savingService): void
    {
        $this->detailMember = Member::query()->with('user')->findOrFail($memberId);
        $this->detailBalances = $savingService->getBalancesSummary($this->detailMember);
        $this->showDetailModal = true;
    }

    public function openArchiveModal(int $memberId): void
    {
        $member = Member::query()->with('user')->findOrFail($memberId);

        $this->archivingMemberId = $member->id;
        $this->archivingMemberName = ($member->user?->name ?? $member->member_code) . " ({$member->member_code})";
        $this->showArchiveModal = true;
    }

    public function save(MemberService $memberService): void
    {
        $validated = $this->validate($this->rules(), $this->messages());

        try {
            if ($this->editingMemberId === null) {
                $created = $memberService->create($validated, $this->ktp_photo);
                $this->dispatch('toast', type: 'success', message: "Anggota {$created->user->name} ({$created->member_code}) berhasil ditambahkan beserta akun loginnya.");
            } else {
                $member = Member::query()->findOrFail($this->editingMemberId);
                $updated = $memberService->update($member, $validated, $this->ktp_photo);
                $this->dispatch('toast', type: 'success', message: "Data anggota {$updated->user->name} ({$updated->member_code}) berhasil diperbarui.");
            }

            $this->closeModals();
        } catch (DomainException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function toggleActive(int $memberId, MemberService $memberService): void
    {
        try {
            $member = Member::query()->findOrFail($memberId);
            $updated = $memberService->toggleActive($member);
            $statusLabel = $updated->user?->is_active ? 'diaktifkan' : 'dinonaktifkan';
            $this->dispatch('toast', type: 'success', message: "Akun anggota {$updated->user?->name} ({$updated->member_code}) berhasil {$statusLabel}.");
        } catch (DomainException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function confirmArchive(MemberService $memberService): void
    {
        if ($this->archivingMemberId === null) {
            return;
        }

        try {
            $member = Member::query()->findOrFail($this->archivingMemberId);
            $label = $this->archivingMemberName;
            $memberService->archive($member);
            $this->dispatch('toast', type: 'success', message: "Anggota {$label} berhasil diarsipkan dan akses loginnya dinonaktifkan.");
            $this->closeModals();
        } catch (DomainException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
            $this->showArchiveModal = false;
        }
    }

    public function closeModals(): void
    {
        $this->showFormModal = false;
        $this->showDetailModal = false;
        $this->showArchiveModal = false;
        $this->resetValidation();
    }

    protected function resetForm(): void
    {
        $this->reset([
            'editingMemberId',
            'editingUserId',
            'existingKtpPhoto',
            'name',
            'email',
            'password',
            'nik',
            'phone',
            'address',
            'join_date',
            'status',
            'ktp_photo',
        ]);
        $this->status = 'active';
        $this->resetValidation();
    }

    protected function rules(): array
    {
        $isEditing = $this->editingMemberId !== null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->editingUserId),
            ],
            'password' => $isEditing
                ? ['nullable', 'string', 'min:8']
                : ['required', 'string', 'min:8'],
            'nik' => [
                'required',
                'digits:16',
                Rule::unique('members', 'nik')->ignore($this->editingMemberId),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'join_date' => ['required', 'date'],
            'status' => ['required', Rule::in(MemberService::VALID_STATUSES)],
            'ktp_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap anggota wajib diisi.',
            'email.required' => 'Alamat email login wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email ini sudah digunakan akun lain.',
            'password.required' => 'Kata sandi awal akun wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus tepat 16 digit angka.',
            'nik.unique' => 'NIK ini sudah terdaftar pada anggota lain.',
            'join_date.required' => 'Tanggal bergabung wajib diisi.',
            'ktp_photo.image' => 'File KTP harus berupa gambar.',
            'ktp_photo.mimes' => 'Format foto KTP harus JPG, PNG, atau WEBP.',
            'ktp_photo.max' => 'Ukuran foto KTP maksimal 2 MB.',
        ];
    }

    public function render(MemberService $memberService): View
    {
        return view('livewire.admin.member-index', [
            'members' => $memberService->getPaginatedList($this->search, $this->statusFilter, 10),
            'summary' => $memberService->getStatusSummary(),
        ]);
    }
}
