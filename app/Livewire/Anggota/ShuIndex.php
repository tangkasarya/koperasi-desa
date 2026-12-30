<?php

namespace App\Livewire\Anggota;

use App\Services\ReportService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Estimasi SHU Saya')]
class ShuIndex extends Component
{
    public int $year;

    public function mount(): void
    {
        $this->year = (int) now()->year;
    }

    public function render(ReportService $reportService): View
    {
        $member = auth()->user()?->member;

        return view('livewire.anggota.shu-index', [
            'member' => $member,
            'estimate' => $member ? $reportService->getMemberShuEstimate($member, $this->year) : null,
            'years' => range((int) now()->year + 1, 2024),
        ]);
    }
}
