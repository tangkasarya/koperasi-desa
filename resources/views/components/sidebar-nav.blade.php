@php
    $role = auth()->user()?->role;

    $menuGroups = match ($role) {
        'admin' => [
            [
                'heading' => 'Ringkasan',
                'items' => [
                    ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'icon' => 'home'],
                ],
            ],
            [
                'heading' => 'Operasional',
                'items' => [
                    ['label' => 'Data Anggota', 'route' => 'admin.members.index', 'pattern' => 'admin.members.*', 'icon' => 'users'],
                    ['label' => 'Transaksi Simpanan', 'route' => 'admin.savings.index', 'pattern' => 'admin.savings.*', 'icon' => 'wallet'],
                    ['label' => 'Pinjaman & Angsuran', 'route' => 'admin.loans.index', 'pattern' => 'admin.loans.*', 'icon' => 'banknotes'],
                    ['label' => 'Buku Kas', 'route' => 'admin.cash-flows.index', 'pattern' => 'admin.cash-flows.*', 'icon' => 'book'],
                ],
            ],
            [
                'heading' => 'Pelaporan & Sistem',
                'items' => [
                    ['label' => 'Laporan & SHU', 'route' => 'admin.reports.index', 'pattern' => 'admin.reports.*', 'icon' => 'chart'],
                    ['label' => 'Pengaturan', 'route' => 'admin.settings.index', 'pattern' => 'admin.settings.*', 'icon' => 'cog'],
                    ['label' => 'Log Aktivitas', 'route' => 'admin.activity-logs.index', 'pattern' => 'admin.activity-logs.*', 'icon' => 'clock'],
                ],
            ],
        ],
        'ketua' => [
            [
                'heading' => 'Ringkasan',
                'items' => [
                    ['label' => 'Dashboard', 'route' => 'ketua.dashboard', 'pattern' => 'ketua.dashboard', 'icon' => 'home'],
                ],
            ],
            [
                'heading' => 'Pengawasan',
                'items' => [
                    ['label' => 'Persetujuan Pinjaman', 'route' => 'ketua.loans.index', 'pattern' => 'ketua.loans.*', 'icon' => 'banknotes'],
                    ['label' => 'Data Simpanan', 'route' => 'ketua.savings.index', 'pattern' => 'ketua.savings.*', 'icon' => 'wallet'],
                    ['label' => 'Buku Kas', 'route' => 'ketua.cash-flows.index', 'pattern' => 'ketua.cash-flows.*', 'icon' => 'book'],
                    ['label' => 'Laporan & SHU', 'route' => 'ketua.reports.index', 'pattern' => 'ketua.reports.*', 'icon' => 'chart'],
                ],
            ],
        ],
        'anggota' => [
            [
                'heading' => 'Ringkasan',
                'items' => [
                    ['label' => 'Dashboard', 'route' => 'anggota.dashboard', 'pattern' => 'anggota.dashboard', 'icon' => 'home'],
                ],
            ],
            [
                'heading' => 'Keanggotaan',
                'items' => [
                    ['label' => 'Simpanan Saya', 'route' => 'anggota.savings.index', 'pattern' => 'anggota.savings.*', 'icon' => 'wallet'],
                    ['label' => 'Pinjaman & Angsuran', 'route' => 'anggota.loans.index', 'pattern' => 'anggota.loans.*', 'icon' => 'banknotes'],
                    ['label' => 'Estimasi SHU', 'route' => 'anggota.shu.index', 'pattern' => 'anggota.shu.*', 'icon' => 'chart'],
                ],
            ],
        ],
        default => [],
    };
@endphp

<nav class="flex-1 overflow-y-auto py-4 space-y-5">
    @foreach ($menuGroups as $group)
        <div>
            <p class="px-4 mb-1.5 text-[10px] font-semibold uppercase tracking-widest text-stone-400">
                {{ $group['heading'] }}
            </p>
            <ul class="space-y-0.5">
                @foreach ($group['items'] as $item)
                    @php
                        $isAvailable = \Illuminate\Support\Facades\Route::has($item['route']);
                        $isActive = $isAvailable && request()->routeIs($item['pattern']);
                    @endphp
                    <li>
                        @if ($isAvailable)
                            <a
                                href="{{ route($item['route']) }}"
                                @click="sidebarOpen = false"
                                class="flex items-center gap-2.5 px-4 py-2 text-[13px] border-l-2 transition-colors {{ $isActive ? 'border-emerald-900 bg-stone-100 text-stone-950 font-semibold' : 'border-transparent text-stone-600 hover:bg-stone-50 hover:text-stone-900 font-medium' }}"
                            >
                                @include('components.sidebar-icon', ['icon' => $item['icon'], 'active' => $isActive])
                                <span class="truncate">{{ $item['label'] }}</span>
                            </a>
                        @else
                            <span
                                title="Modul belum diaktifkan"
                                class="flex items-center gap-2.5 px-4 py-2 text-[13px] border-l-2 border-transparent text-stone-400/80 cursor-not-allowed select-none"
                            >
                                @include('components.sidebar-icon', ['icon' => $item['icon'], 'active' => false])
                                <span class="truncate">{{ $item['label'] }}</span>
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach

    <div class="pt-3 border-t border-stone-200/80">
        <ul class="space-y-0.5">
            <li>
                <a
                    href="{{ route('profile') }}"
                    @click="sidebarOpen = false"
                    class="flex items-center gap-2.5 px-4 py-2 text-[13px] border-l-2 transition-colors {{ request()->routeIs('profile') ? 'border-emerald-900 bg-stone-100 text-stone-950 font-semibold' : 'border-transparent text-stone-600 hover:bg-stone-50 hover:text-stone-900 font-medium' }}"
                >
                    @include('components.sidebar-icon', ['icon' => 'user', 'active' => request()->routeIs('profile')])
                    <span>Profil Akun</span>
                </a>
            </li>
        </ul>
    </div>
</nav>
