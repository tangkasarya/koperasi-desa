<div class="space-y-6">
    <div class="pb-4 border-b border-stone-200">
        <h2 class="text-xl font-bold tracking-tight text-stone-900">Log Aktivitas Sistem (Audit Trail)</h2>
        <p class="text-sm text-stone-500 mt-0.5">
            Catatan permanen setiap perubahan data anggota, mutasi simpanan, persetujuan pinjaman, angsuran, kas, dan pengaturan.
        </p>
    </div>

    <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-stone-200 bg-stone-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari keterangan, nama pelaku, aksi, atau alamat IP..."
                class="flex-1 max-w-md bg-white border-stone-300 text-stone-900 placeholder-stone-400 focus:border-emerald-800 focus:ring-emerald-800/20 rounded-md text-sm py-2"
            >

            <select wire:model.live="moduleFilter" class="bg-white border-stone-300 text-stone-700 rounded-md text-sm py-2">
                <option value="">Semua Modul</option>
                <option value="member.">Anggota</option>
                <option value="saving.">Simpanan</option>
                <option value="loan.">Pinjaman &amp; Angsuran</option>
                <option value="cash_flow.">Buku Kas</option>
                <option value="settings.">Pengaturan</option>
            </select>
        </div>

        @if ($logs->isEmpty())
            <div class="px-5 py-12 text-center text-sm text-stone-500">
                Belum ada catatan log aktivitas yang sesuai.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-stone-200 bg-stone-50/70 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <th class="px-5 py-2.5 text-left">Waktu</th>
                            <th class="px-3 py-2.5 text-left">Pelaku</th>
                            <th class="px-3 py-2.5 text-left">Aksi</th>
                            <th class="px-3 py-2.5 text-left">Deskripsi</th>
                            <th class="px-5 py-2.5 text-right">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($logs as $log)
                            <tr class="hover:bg-stone-50/70">
                                <td class="px-5 py-3 whitespace-nowrap font-mono text-xs text-stone-500 tabular-nums">
                                    {{ $log->created_at?->format('d/m/Y H:i:s') }}
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap font-medium text-stone-800">
                                    {{ $log->user?->name ?? 'Sistem' }}
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span class="font-mono text-xs px-2 py-0.5 rounded bg-stone-100 border border-stone-200 text-stone-700">
                                        {{ $log->action }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-xs text-stone-600 leading-relaxed">
                                    {{ $log->description }}
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap text-right font-mono text-xs text-stone-400">
                                    {{ $log->ip_address ?: '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="px-5 py-3.5 border-t border-stone-200 bg-stone-50/40">
                    {{ $logs->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
