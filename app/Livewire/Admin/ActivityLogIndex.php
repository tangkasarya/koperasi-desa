<?php

namespace App\Livewire\Admin;

use App\Services\ActivityLogService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Log Aktivitas')]
class ActivityLogIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public string $moduleFilter = '';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedModuleFilter(): void { $this->resetPage(); }

    public function render(ActivityLogService $activityLogService): View
    {
        return view('livewire.admin.activity-log-index', [
            'logs' => $activityLogService->getPaginatedLogs($this->search, $this->moduleFilter, 20),
        ]);
    }
}
