<?php

namespace App\Livewire\Dashboard;

use App\Services\DashboardService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard Anggota')]
class AnggotaDashboard extends Component
{
    public function render(DashboardService $dashboardService): View
    {
        $member = auth()->user()?->member;

        return view('livewire.dashboard.anggota-dashboard', [
            'summary' => $member ? $dashboardService->getAnggotaSummary($member) : null,
        ]);
    }
}
