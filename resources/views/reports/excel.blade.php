<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
</head>
<body>
    <table border="0">
        <tr><td colspan="8" style="font-size:16px;font-weight:bold;">{{ strtoupper($koperasiName) }}</td></tr>
        <tr><td colspan="8" style="font-size:13px;font-weight:bold;">{{ $title }}</td></tr>
        <tr><td colspan="8" style="font-size:11px;">Periode: {{ $data['period_label'] ?? "Tahun {$year}" }} | Diekspor: {{ $printedAt }} oleh {{ $printedBy }}</td></tr>
        <tr><td colspan="8"></td></tr>
    </table>

    @include('reports.table-body', ['type' => $type, 'data' => $data, 'forExport' => true])
</body>
</html>
