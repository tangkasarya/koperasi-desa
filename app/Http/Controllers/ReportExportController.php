<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\ReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportExportController extends Controller
{
    public function print(Request $request, ReportService $reportService): View
    {
        $payload = $this->buildReportPayload($request, $reportService);

        return view('reports.print', $payload);
    }

    public function excel(Request $request, ReportService $reportService): Response
    {
        $payload = $this->buildReportPayload($request, $reportService);
        $html = view('reports.excel', $payload)->render();

        $filename = sprintf(
            'laporan-%s-%d%s.xls',
            $payload['type'],
            $payload['year'],
            $payload['month'] ? '-' . str_pad((string) $payload['month'], 2, '0', STR_PAD_LEFT) : ''
        );

        // Tambahkan UTF-8 BOM agar karakter dan simbol Rupiah terbaca rapi di Microsoft Excel
        $content = "\xEF\xBB\xBF" . $html;

        return response($content, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    protected function buildReportPayload(Request $request, ReportService $reportService): array
    {
        $type = (string) $request->query('type', 'members');
        if (! in_array($type, ['members', 'savings', 'loans', 'cash_flows', 'shu'], true)) {
            $type = 'members';
        }

        $year = (int) $request->query('year', now()->year);
        if ($year < 2020 || $year > 2100) {
            $year = (int) now()->year;
        }

        $rawMonth = $request->query('month');
        $month = ($rawMonth !== null && $rawMonth !== '' && ctype_digit((string) $rawMonth) && (int) $rawMonth >= 1 && (int) $rawMonth <= 12)
            ? (int) $rawMonth
            : null;

        $status = (string) $request->query('status', '');
        $rawShuOverride = $request->query('shu_profit');
        $shuOverride = ($rawShuOverride !== null && $rawShuOverride !== '' && is_numeric($rawShuOverride))
            ? (float) $rawShuOverride
            : null;

        $data = match ($type) {
            'members' => $reportService->getMembersReport(),
            'savings' => $reportService->getSavingsReport($year, $month),
            'loans' => $reportService->getLoansReport($year, $status),
            'cash_flows' => $reportService->getCashFlowsReport($year, $month),
            'shu' => $reportService->calculateShu($year, $shuOverride),
        };

        $titles = [
            'members' => 'Laporan Rekapitulasi Anggota & Simpanan',
            'savings' => 'Laporan Transaksi Simpanan',
            'loans' => 'Laporan Pinjaman & Realisasi Angsuran',
            'cash_flows' => 'Laporan Buku Kas Operasional',
            'shu' => 'Laporan Perhitungan & Pembagian SHU Tahunan',
        ];

        return [
            'type' => $type,
            'title' => $titles[$type],
            'year' => $year,
            'month' => $month,
            'status' => $status,
            'koperasiName' => (string) Setting::getValue('koperasi_name', 'Koperasi Simpan Pinjam Desa Maju'),
            'printedAt' => now()->format('d/m/Y H:i'),
            'printedBy' => auth()->user()?->name ?? 'Pengurus',
            'data' => $data,
        ];
    }
}
