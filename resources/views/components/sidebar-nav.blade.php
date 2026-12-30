@php
    $role = auth()->user()?->role;

    $menuGroups = match ($role) {
        'admin' => [
            [
                'heading' => 'Utama',
                'items' => [
                    ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'icon' => 'home'],
                ],
            ],
            [
                'heading' => 'Master & Transaksi',
                'items' => [
                    ['label' => 'Data Anggota', 'route' => 'admin.members.index', 'pattern' => 'admin.members.*', 'icon' => 'users'],
                    ['label' => 'Transaksi Simpanan', 'route' => 'admin.savings.index', 'pattern' => 'admin.savings.*', 'icon' => 'wallet'],
                    ['label' => 'Pinjaman & Angsuran', 'route' => 'admin.loans.index', 'pattern' => 'admin.loans.*', 'icon' => 'banknotes'],
                    ['label' => 'Buku Kas', 'route' => 'admin.cash-flows.index', 'pattern' => 'admin.cash-flows.*', 'icon' => 'book'],
                ],
            ],
            [
                'heading' => 'Laporan & Sistem',
                'items' => [
                    ['label' => 'Laporan & SHU', 'route' => 'admin.reports.index', 'pattern' => 'admin.reports.*', 'icon' => 'chart'],
                    ['label' => 'Pengaturan Koperasi', 'route' => 'admin.settings.index', 'pattern' => 'admin.settings.*', 'icon' => 'cog'],
                    ['label' => 'Log Aktivitas', 'route' => 'admin.activity-logs.index', 'pattern' => 'admin.activity-logs.*', 'icon' => 'clock'],
                ],
            ],
        ],
        'ketua' => [
            [
                'heading' => 'Utama',
                'items' => [
                    ['label' => 'Dashboard', 'route' => 'ketua.dashboard', 'pattern' => 'ketua.dashboard', 'icon' => 'home'],
                ],
            ],
            [
                'heading' => 'Pengawasan & Persetujuan',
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
                'heading' => 'Utama',
                'items' => [
                    ['label' => 'Dashboard', 'route' => 'anggota.dashboard', 'pattern' => 'anggota.dashboard', 'icon' => 'home'],
                ],
            ],
            [
                'heading' => 'Layanan Anggota',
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

<nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
    @foreach ($menuGroups as $group)
        <div>
            <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                {{ $group['heading'] }}
            </p>
            <ul class="space-y-1">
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
                                class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ $isActive ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/80' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                            >
                                @include('components.sidebar-icon', ['icon' => $item['icon'], 'active' => $isActive])
                                <span class="truncate">{{ $item['label'] }}</span>
                            </a>
                        @else
                            <div
                                title="Modul sedang dalam tahap pengembangan"
                                class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-sm font-medium text-slate-400 cursor-not-allowed select-none"
                            >
                                <span class="flex items-center gap-3 min-w-0">
                                    @include('components.sidebar-icon', ['icon' => $item['icon'], 'active' => false])
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </span>
                                <span class="shrink-0 text-[10px] font-semibold px-1.5 py-0.5 rounded bg-slate-100 text-slate-400">
                                    Segera
                                </span>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach

    <div class="pt-4 border-t border-slate-200">
        <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
            Akun
        </p>
        <ul class="space-y-1">
            <li>
                <a
                    href="{{ route('profile') }}"
                    @click="sidebarOpen = false"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('profile') ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/80' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                >
                    @include('components.sidebar-icon', ['icon' => 'user', 'active' => request()->routeIs('profile')])
                    <span>Profil Saya</span>
                </a>
            </li>
            <li>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-rose-600 hover:bg-rose-50 transition-colors"
                    >
                        @include('components.sidebar-icon', ['icon' => 'logout', 'active' => false])
                        <span>Keluar</span>
                    </button>
                </form>
            </li>
        </ul>
    </div>
</nav>
