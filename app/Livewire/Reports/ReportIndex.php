<?php

namespace App\Livewire\Reports;

use App\Services\ReportService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Laporan & SHU')]
class ReportIndex extends Component
{
    public string $activeTab = 'members';
    public int $year;
    public string $month = '';
    public string $loanStatus = '';
    public string $simulatedNetProfit = '';

    public function mount(): void
    {
        $this->year = (int) now()->year;
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['members', 'savings', 'loans', 'cash_flows', 'shu'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function getExportParamsProperty(): array
    {
        $params = [
            'type' => $this->activeTab,
            'year' => $this->year,
        ];

        if (in_array($this->activeTab, ['savings', 'cash_flows'], true) && $this->month !== '') {
            $params['month'] = (int) $this->month;
        }

        if ($this->activeTab === 'loans' && $this->loanStatus !== '') {
            $params['status'] = $this->loanStatus;
        }

        if ($this->activeTab === 'shu' && $this->simulatedNetProfit !== '' && is_numeric($this->simulatedNetProfit)) {
            $params['shu_profit'] = (float) $this->simulatedNetProfit;
        }

        return $params;
    }

    public function render(ReportService $reportService): View
    {
        $monthInt = ($this->month !== '' && ctype_digit($this->month)) ? (int) $this->month : null;
        $shuOverride = ($this->simulatedNetProfit !== '' && is_numeric($this->simulatedNetProfit))
            ? (float) $this->simulatedNetProfit
            : null;

        $reportData = match ($this->activeTab) {
            'members' => $reportService->getMembersReport(),
            'savings' => $reportService->getSavingsReport($this->year, $monthInt),
            'loans' => $reportService->getLoansReport($this->year, $this->loanStatus),
            'cash_flows' => $reportService->getCashFlowsReport($this->year, $monthInt),
            'shu' => $reportService->calculateShu($this->year, $shuOverride),
            default => $reportService->getMembersReport(),
        };

        return view('livewire.reports.report-index', [
            'reportData' => $reportData,
            'years' => range((int) now()->year + 1, 2024),
        ]);
    }
}
