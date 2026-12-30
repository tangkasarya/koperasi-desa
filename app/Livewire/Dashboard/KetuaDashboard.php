<?php

namespace App\Livewire\Dashboard;

use App\Services\DashboardService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard Ketua Koperasi')]
class KetuaDashboard extends Component
{
    public function render(DashboardService $dashboardService): View
    {
        return view('livewire.dashboard.ketua-dashboard', [
            'summary' => $dashboardService->getKetuaSummary(),
        ]);
    }
}
