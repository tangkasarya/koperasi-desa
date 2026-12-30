@php
    $tableClass = ($forExport ?? false) ? 'border-collapse w-full' : 'w-full text-sm';
    $thClass = ($forExport ?? false) ? 'border border-stone-400 px-2 py-1.5 bg-stone-100 text-xs font-bold' : 'px-4 py-2.5 text-[11px] font-semibold uppercase tracking-wider text-stone-500';
    $tdClass = ($forExport ?? false) ? 'border border-stone-300 px-2 py-1.5 text-xs' : 'px-4 py-3 text-sm';
@endphp

@if ($type === 'members')
    <table class="{{ $tableClass }}" @if($forExport ?? false) border="1" @endif>
        <thead>
            <tr class="{{ ($forExport ?? false) ? '' : 'border-b border-stone-200 bg-stone-50/70' }}">
                <th class="{{ $thClass }} text-left">Kode</th>
                <th class="{{ $thClass }} text-left">Nama Anggota</th>
                <th class="{{ $thClass }} text-left">NIK</th>
                <th class="{{ $thClass }} text-left">Status</th>
                <th class="{{ $thClass }} text-right">Pokok</th>
                <th class="{{ $thClass }} text-right">Wajib</th>
                <th class="{{ $thClass }} text-right">Sukarela</th>
                <th class="{{ $thClass }} text-right">Total Simpanan</th>
            </tr>
        </thead>
        <tbody class="{{ ($forExport ?? false) ? '' : 'divide-y divide-stone-100' }}">
            @forelse ($data['rows'] as $row)
                <tr>
                    <td class="{{ $tdClass }} font-mono text-xs whitespace-nowrap">{{ $row['member_code'] }}</td>
                    <td class="{{ $tdClass }} font-medium text-stone-900">{{ $row['name'] }}</td>
                    <td class="{{ $tdClass }} font-mono text-xs tabular-nums">{{ $row['nik'] }}</td>
                    <td class="{{ $tdClass }} capitalize">{{ $row['status'] }}</td>
                    <td class="{{ $tdClass }} text-right tabular-nums whitespace-nowrap">Rp {{ number_format($row['pokok'], 0, ',', '.') }}</td>
                    <td class="{{ $tdClass }} text-right tabular-nums whitespace-nowrap">Rp {{ number_format($row['wajib'], 0, ',', '.') }}</td>
                    <td class="{{ $tdClass }} text-right tabular-nums whitespace-nowrap">Rp {{ number_format($row['sukarela'], 0, ',', '.') }}</td>
                    <td class="{{ $tdClass }} text-right font-semibold tabular-nums whitespace-nowrap">Rp {{ number_format($row['total_savings'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-5 py-10 text-center text-stone-500">Belum ada data anggota.</td></tr>
            @endforelse
        </tbody>
        @if (! empty($data['rows']))
            <tfoot>
                <tr class="bg-stone-50 font-bold border-t border-stone-300">
                    <td colspan="4" class="{{ $tdClass }}">TOTAL ({{ $data['count'] }} anggota)</td>
                    <td class="{{ $tdClass }} text-right tabular-nums">Rp {{ number_format($data['totals']['pokok'], 0, ',', '.') }}</td>
                    <td class="{{ $tdClass }} text-right tabular-nums">Rp {{ number_format($data['totals']['wajib'], 0, ',', '.') }}</td>
                    <td class="{{ $tdClass }} text-right tabular-nums">Rp {{ number_format($data['totals']['sukarela'], 0, ',', '.') }}</td>
                    <td class="{{ $tdClass }} text-right tabular-nums">Rp {{ number_format($data['totals']['total'], 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

@elseif ($type === 'savings')
    <table class="{{ $tableClass }}" @if($forExport ?? false) border="1" @endif>
        <thead>
            <tr class="{{ ($forExport ?? false) ? '' : 'border-b border-stone-200 bg-stone-50/70' }}">
                <th class="{{ $thClass }} text-left">Tanggal</th>
                <th class="{{ $thClass }} text-left">Anggota</th>
                <th class="{{ $thClass }} text-left">Jenis</th>
                <th class="{{ $thClass }} text-left">Arah</th>
                <th class="{{ $thClass }} text-left">Catatan</th>
                <th class="{{ $thClass }} text-right">Nominal</th>
                <th class="{{ $thClass }} text-right">Saldo Akhir</th>
            </tr>
        </thead>
        <tbody class="{{ ($forExport ?? false) ? '' : 'divide-y divide-stone-100' }}">
            @forelse ($data['transactions'] as $tx)
                <tr>
                    <td class="{{ $tdClass }} font-mono text-xs tabular-nums whitespace-nowrap">{{ $tx->transaction_date?->format('d/m/Y') }}</td>
                    <td class="{{ $tdClass }}">{{ $tx->member?->user?->name ?? '-' }} ({{ $tx->member?->member_code }})</td>
                    <td class="{{ $tdClass }} capitalize">{{ $tx->type }}</td>
                    <td class="{{ $tdClass }}">{{ $tx->direction === 'in' ? 'Setor' : 'Tarik' }}</td>
                    <td class="{{ $tdClass }}">{{ $tx->notes ?: '-' }}</td>
                    <td class="{{ $tdClass }} text-right font-semibold tabular-nums whitespace-nowrap {{ $tx->direction === 'in' ? 'text-emerald-800' : 'text-rose-700' }}">
                        {{ $tx->direction === 'in' ? '+' : '-' }} Rp {{ number_format((float) $tx->amount, 0, ',', '.') }}
                    </td>
                    <td class="{{ $tdClass }} text-right font-mono text-xs tabular-nums whitespace-nowrap">Rp {{ number_format((float) $tx->balance_after, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-10 text-center text-stone-500">Tidak ada transaksi simpanan aktif pada periode {{ $data['period_label'] }}.</td></tr>
            @endforelse
        </tbody>
    </table>

@elseif ($type === 'loans')
    <table class="{{ $tableClass }}" @if($forExport ?? false) border="1" @endif>
        <thead>
            <tr class="{{ ($forExport ?? false) ? '' : 'border-b border-stone-200 bg-stone-50/70' }}">
                <th class="{{ $thClass }} text-left">Kode &amp; Tanggal</th>
                <th class="{{ $thClass }} text-left">Anggota</th>
                <th class="{{ $thClass }} text-left">Status</th>
                <th class="{{ $thClass }} text-right">Pokok</th>
                <th class="{{ $thClass }} text-right">Total Kewajiban</th>
                <th class="{{ $thClass }} text-right">Terbayar</th>
                <th class="{{ $thClass }} text-right">Sisa Pokok</th>
            </tr>
        </thead>
        <tbody class="{{ ($forExport ?? false) ? '' : 'divide-y divide-stone-100' }}">
            @forelse ($data['rows'] as $row)
                <tr>
                    <td class="{{ $tdClass }} font-mono text-xs whitespace-nowrap">{{ $row['loan_code'] }} ({{ $row['applied_at'] }})</td>
                    <td class="{{ $tdClass }}">{{ $row['member_name'] }} ({{ $row['member_code'] }})</td>
                    <td class="{{ $tdClass }} uppercase text-xs font-medium">{{ $row['status'] }} ({{ $row['paid_count'] }}/{{ $row['tenor_months'] }})</td>
                    <td class="{{ $tdClass }} text-right tabular-nums whitespace-nowrap">Rp {{ number_format($row['amount'], 0, ',', '.') }}</td>
                    <td class="{{ $tdClass }} text-right tabular-nums whitespace-nowrap">Rp {{ number_format($row['total_payable'], 0, ',', '.') }}</td>
                    <td class="{{ $tdClass }} text-right tabular-nums whitespace-nowrap text-emerald-800">Rp {{ number_format($row['total_paid'], 0, ',', '.') }}</td>
                    <td class="{{ $tdClass }} text-right font-semibold tabular-nums whitespace-nowrap">Rp {{ number_format($row['remaining_principal'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-10 text-center text-stone-500">Tidak ada data pinjaman pada periode {{ $data['period_label'] }}.</td></tr>
            @endforelse
        </tbody>
    </table>

@elseif ($type === 'cash_flows')
    <table class="{{ $tableClass }}" @if($forExport ?? false) border="1" @endif>
        <thead>
            <tr class="{{ ($forExport ?? false) ? '' : 'border-b border-stone-200 bg-stone-50/70' }}">
                <th class="{{ $thClass }} text-left">Tanggal</th>
                <th class="{{ $thClass }} text-left">Kategori</th>
                <th class="{{ $thClass }} text-left">Keterangan</th>
                <th class="{{ $thClass }} text-right">Kas Masuk</th>
                <th class="{{ $thClass }} text-right">Kas Keluar</th>
            </tr>
        </thead>
        <tbody class="{{ ($forExport ?? false) ? '' : 'divide-y divide-stone-100' }}">
            @forelse ($data['flows'] as $flow)
                <tr>
                    <td class="{{ $tdClass }} font-mono text-xs tabular-nums whitespace-nowrap">{{ $flow->transaction_date?->format('d/m/Y') }}</td>
                    <td class="{{ $tdClass }} capitalize">{{ str_replace('_', ' ', $flow->category) }}</td>
                    <td class="{{ $tdClass }}">{{ $flow->description }}</td>
                    <td class="{{ $tdClass }} text-right tabular-nums whitespace-nowrap text-emerald-800">
                        {{ $flow->type === 'in' ? 'Rp ' . number_format((float) $flow->amount, 0, ',', '.') : '-' }}
                    </td>
                    <td class="{{ $tdClass }} text-right tabular-nums whitespace-nowrap text-rose-700">
                        {{ $flow->type === 'out' ? 'Rp ' . number_format((float) $flow->amount, 0, ',', '.') : '-' }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-stone-500">Tidak ada mutasi kas aktif pada periode {{ $data['period_label'] }}.</td></tr>
            @endforelse
        </tbody>
        @if ($data['flows']->isNotEmpty())
            <tfoot>
                <tr class="bg-stone-50 font-bold border-t border-stone-300">
                    <td colspan="3" class="{{ $tdClass }}">TOTAL PERIODE {{ strtoupper($data['period_label']) }} (Selisih: Rp {{ number_format($data['net'], 0, ',', '.') }})</td>
                    <td class="{{ $tdClass }} text-right tabular-nums">Rp {{ number_format($data['total_in'], 0, ',', '.') }}</td>
                    <td class="{{ $tdClass }} text-right tabular-nums">Rp {{ number_format($data['total_out'], 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

@elseif ($type === 'shu')
    <table class="{{ $tableClass }}" @if($forExport ?? false) border="1" @endif>
        <thead>
            <tr class="{{ ($forExport ?? false) ? '' : 'border-b border-stone-200 bg-stone-50/70' }}">
                <th class="{{ $thClass }} text-left">Kode</th>
                <th class="{{ $thClass }} text-left">Nama Anggota</th>
                <th class="{{ $thClass }} text-right">Simpanan Aktif</th>
                <th class="{{ $thClass }} text-right">Kontribusi Jasa</th>
                <th class="{{ $thClass }} text-right">SHU Jasa Modal</th>
                <th class="{{ $thClass }} text-right">SHU Jasa Usaha</th>
                <th class="{{ $thClass }} text-right">Total SHU</th>
            </tr>
        </thead>
        <tbody class="{{ ($forExport ?? false) ? '' : 'divide-y divide-stone-100' }}">
            @forelse ($data['rows'] as $row)
                <tr>
                    <td class="{{ $tdClass }} font-mono text-xs whitespace-nowrap">{{ $row['member_code'] }}</td>
                    <td class="{{ $tdClass }} font-medium text-stone-900">{{ $row['name'] }}</td>
                    <td class="{{ $tdClass }} text-right tabular-nums whitespace-nowrap">Rp {{ number_format($row['saving_balance'], 0, ',', '.') }}</td>
                    <td class="{{ $tdClass }} text-right tabular-nums whitespace-nowrap">Rp {{ number_format($row['usaha_contribution'], 0, ',', '.') }}</td>
                    <td class="{{ $tdClass }} text-right tabular-nums whitespace-nowrap">Rp {{ number_format($row['jasa_modal'], 0, ',', '.') }}</td>
                    <td class="{{ $tdClass }} text-right tabular-nums whitespace-nowrap">Rp {{ number_format($row['jasa_usaha'], 0, ',', '.') }}</td>
                    <td class="{{ $tdClass }} text-right font-bold text-emerald-900 tabular-nums whitespace-nowrap">Rp {{ number_format($row['total_shu'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-10 text-center text-stone-500">Belum ada data anggota untuk perhitungan SHU.</td></tr>
            @endforelse
        </tbody>
        @if (! empty($data['rows']))
            <tfoot>
                <tr class="bg-stone-50 font-bold border-t border-stone-300">
                    <td colspan="2" class="{{ $tdClass }}">TOTAL DISTRIBUSI SHU ({{ $data['year'] }})</td>
                    <td class="{{ $tdClass }} text-right tabular-nums">Rp {{ number_format($data['total_all_savings'], 0, ',', '.') }}</td>
                    <td class="{{ $tdClass }} text-right tabular-nums">Rp {{ number_format($data['total_all_usaha'], 0, ',', '.') }}</td>
                    <td class="{{ $tdClass }} text-right tabular-nums">Rp {{ number_format($data['pool_jasa_modal'], 0, ',', '.') }}</td>
                    <td class="{{ $tdClass }} text-right tabular-nums">Rp {{ number_format($data['pool_jasa_usaha'], 0, ',', '.') }}</td>
                    <td class="{{ $tdClass }} text-right tabular-nums">Rp {{ number_format($data['distributed_total'], 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        @endif
    </table>
@endif
