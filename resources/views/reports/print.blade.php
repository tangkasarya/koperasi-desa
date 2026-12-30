<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} — {{ $koperasiName }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        @vite(['resources/css/app.css'])
        <style>
            @media print {
                .no-print { display: none !important; }
                body { background: #ffffff !important; }
                @page { size: A4 landscape; margin: 14mm; }
            }
        </style>
    </head>
    <body class="font-sans antialiased bg-stone-100 text-stone-900">
        <!-- Toolbar Cetak (hilang saat print/PDF) -->
        <div class="no-print sticky top-0 z-10 bg-white border-b border-stone-200 px-6 py-3 flex items-center justify-between">
            <span class="text-sm font-medium text-stone-700">Pratinjau Cetak / Simpan sebagai PDF (A4)</span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="window.close()" class="px-3.5 py-2 text-xs font-medium rounded-md border border-stone-300 text-stone-700 hover:bg-stone-50">
                    Tutup Tab
                </button>
                <button type="button" onclick="window.print()" class="px-4 py-2 text-xs font-semibold rounded-md bg-emerald-900 text-white hover:bg-emerald-800">
                    Cetak / Simpan PDF
                </button>
            </div>
        </div>

        <!-- Lembar Dokumen Resmi Ber-Kop -->
        <div class="max-w-6xl mx-auto my-6 bg-white p-8 sm:p-10 shadow-sm print:shadow-none print:my-0 print:p-0">
            <!-- Kop Koperasi dengan Logo Resmi -->
            <div class="pb-4 border-b-2 border-stone-900 mb-6 flex items-center justify-center gap-4">
                <x-koperasi-logo class="w-14 h-14 shrink-0" />
                <div class="text-center">
                    <h1 class="text-xl font-bold uppercase tracking-wide text-stone-950">{{ $koperasiName }}</h1>
                    <p class="text-xs text-stone-600 mt-0.5">Sistem Informasi Koperasi Simpan Pinjam Desa</p>
                    <h2 class="text-base font-semibold text-stone-900 mt-2 uppercase">{{ $title }}</h2>
                    <p class="text-xs text-stone-500 mt-0.5">
                        Periode: {{ $data['period_label'] ?? "Tahun {$year}" }} &middot; Dicetak: {{ $printedAt }} oleh {{ $printedBy }}
                    </p>
                </div>
            </div>

            <!-- Tabel Isi Laporan -->
            @include('reports.table-body', ['type' => $type, 'data' => $data, 'forExport' => true])

            <!-- Kolom Tanda Tangan Pengurus -->
            <div class="mt-12 grid grid-cols-2 gap-12 text-center text-xs text-stone-800">
                <div>
                    <p>Mengetahui,</p>
                    <p class="font-semibold mt-0.5">Ketua Koperasi</p>
                    <div class="h-16"></div>
                    <p class="font-semibold underline underline-offset-4">( ________________________ )</p>
                </div>
                <div>
                    <p>Dibuat Oleh,</p>
                    <p class="font-semibold mt-0.5">Admin / Bendahara</p>
                    <div class="h-16"></div>
                    <p class="font-semibold underline underline-offset-4">{{ $printedBy }}</p>
                </div>
            </div>
        </div>
    </body>
</html>
