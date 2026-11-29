@php
    /** @var \App\Models\User $authUser */
    $authUser = auth()->user();

    $menuGroups = [
        'Utama' => [
            ['label' => 'Dashboard', 'route' => 'inventory.dashboard', 'active' => 'inventory.dashboard', 'can' => 'view-dashboard', 'icon' => 'M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25'],
            ['label' => 'Notifikasi', 'route' => 'notifications.index', 'active' => 'notifications.*', 'can' => null, 'icon' => 'M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0', 'badge' => $unreadCount, 'badgeColor' => 'bg-rose-500'],
        ],
        'Operasional Gudang' => [
            ['label' => 'Penerimaan Produksi', 'route' => 'wms.inbound.index', 'active' => 'wms.inbound.*', 'can' => 'record-stock-movements', 'icon' => 'M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3', 'badge' => $inboundBatchCount ?? 0, 'badgeColor' => 'bg-cyan-500'],
            ['label' => 'Alokasi Lokasi Rak', 'route' => 'wms.putaway.index', 'active' => 'wms.putaway.*', 'can' => 'record-stock-movements', 'icon' => 'M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z', 'badge' => $putawayQueueCount ?? 0, 'badgeColor' => 'bg-amber-500'],
            ['label' => 'Pengeluaran / Picking', 'route' => 'wms.outbound.index', 'active' => 'wms.outbound.*', 'can' => 'record-stock-movements', 'icon' => 'M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12', 'badge' => $outboundPickingCount ?? 0, 'badgeColor' => 'bg-teal-500'],
        ],
        'Inventaris' => [
            ['label' => 'Produk & Stok', 'route' => 'products.index', 'active' => 'products.*', 'can' => 'view-dashboard', 'icon' => 'M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z', 'badge' => $lowStockCount, 'badgeColor' => 'bg-rose-500'],
            ['label' => 'Mutasi Stok', 'route' => 'stock-movements.index', 'active' => 'stock-movements.*', 'can' => 'record-stock-movements', 'icon' => 'M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5'],
            ['label' => 'Supplier', 'route' => 'suppliers.index', 'active' => 'suppliers.*', 'can' => 'manage-suppliers', 'icon' => 'M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12'],
        ],
        'Pengadaan' => [
            ['label' => 'Purchase Order', 'route' => 'purchase-orders.index', 'active' => 'purchase-orders.*', 'can' => 'view-purchase-orders', 'icon' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z', 'badge' => $draftPoCount, 'badgeColor' => 'bg-amber-500'],
            ['label' => 'Laporan & Export', 'route' => 'reports.index', 'active' => 'reports.*', 'can' => 'export-reports', 'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z'],
        ],
        'Administrasi' => [
            ['label' => 'Pengguna & Role', 'route' => 'users.index', 'active' => 'users.*', 'can' => 'manage-users', 'icon' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z'],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — AutoInventory Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="h-full text-slate-800 antialiased" x-data="{ sidebarOpen: false }">

<!-- Mobile sidebar backdrop -->
<div x-cloak x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 z-40 bg-slate-900/60 lg:hidden" @click="sidebarOpen = false"></div>

<!-- Sidebar -->
<aside class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-slate-900 text-slate-300 transition-transform duration-200 lg:translate-x-0"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-800 px-5">
        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-cyan-500 shadow-lg shadow-indigo-500/30">
            <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
        </div>
        <div>
            <div class="text-sm font-bold tracking-tight text-white">AutoInventory</div>
            <div class="text-[11px] text-slate-400">Warehouse &amp; Reorder System</div>
        </div>
    </div>

    <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
        @foreach ($menuGroups as $groupLabel => $items)
            @php
                $visibleItems = array_filter($items, fn (array $item): bool => $item['can'] === null || $authUser->can($item['can']));
            @endphp
            @if (count($visibleItems) > 0)
                <div>
                    <div class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $groupLabel }}</div>
                    <ul class="space-y-1">
                        @foreach ($visibleItems as $item)
                            @php $isActive = request()->routeIs($item['active']); @endphp
                            <li>
                                <a href="{{ route($item['route']) }}"
                                   class="group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition {{ $isActive ? 'bg-indigo-600 text-white shadow-md shadow-indigo-900/40' : 'hover:bg-slate-800 hover:text-white' }}">
                                    <svg class="h-5 w-5 shrink-0 {{ $isActive ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/></svg>
                                    <span class="flex-1">{{ $item['label'] }}</span>
                                    @if (!empty($item['badge']))
                                        <span class="rounded-full {{ $item['badgeColor'] }} px-2 py-0.5 text-[10px] font-bold text-white">{{ $item['badge'] }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach
    </nav>

    <div class="border-t border-slate-800 p-4">
        <div class="flex items-center gap-3">
            <div class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-700 text-xs font-bold text-white">{{ $authUser->initials() }}</div>
            <div class="min-w-0 flex-1">
                <div class="truncate text-sm font-semibold text-white">{{ $authUser->name }}</div>
                <div class="truncate text-[11px] text-slate-400">{{ $authUser->role->label() }}</div>
            </div>
        </div>
    </div>
</aside>

<!-- Main wrapper -->
<div class="lg:pl-64">
    <!-- Topbar -->
    <header class="sticky top-0 z-30 flex h-16 items-center gap-4 border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6">
        <button type="button" class="rounded-md p-2 text-slate-500 hover:bg-slate-100 lg:hidden" @click="sidebarOpen = true">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
        </button>

        <div class="min-w-0 flex-1">
            <nav class="flex items-center gap-1.5 text-xs text-slate-400">
                <a href="{{ route('inventory.dashboard') }}" class="hover:text-slate-600">Home</a>
                <span>/</span>
                <span class="text-slate-600">@yield('title', 'Dashboard')</span>
            </nav>
            <h1 class="truncate text-base font-semibold text-slate-900">@yield('title', 'Dashboard')</h1>
        </div>

        <div class="flex items-center gap-2">
            <!-- Notification bell -->
            <a href="{{ route('notifications.index') }}" class="relative rounded-full p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-700" title="Notifikasi">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
                @if ($unreadCount > 0)
                    <span class="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                @endif
            </a>

            <!-- User dropdown -->
            <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                <button type="button" @click="open = !open" class="flex items-center gap-2.5 rounded-full py-1 pl-1 pr-3 hover:bg-slate-100">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-600 text-xs font-bold text-white">{{ $authUser->initials() }}</span>
                    <span class="hidden text-left sm:block">
                        <span class="block text-sm font-semibold leading-tight text-slate-800">{{ $authUser->name }}</span>
                        <span class="block text-[11px] leading-tight text-slate-500">{{ $authUser->role->label() }}</span>
                    </span>
                    <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                </button>
                <div x-cloak x-show="open" x-transition class="absolute right-0 mt-2 w-72 origin-top-right rounded-xl border border-slate-200 bg-white p-2 shadow-xl">
                    <div class="border-b border-slate-100 px-3 pb-3 pt-1">
                        <div class="text-sm font-semibold text-slate-900">{{ $authUser->name }}</div>
                        <div class="text-xs text-slate-500">{{ $authUser->email }}</div>
                        <span class="mt-2 inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $authUser->role->badgeClasses() }}">{{ $authUser->role->label() }}</span>
                    </div>
                    @if (! app()->isProduction())
                        <div class="border-b border-slate-100 px-2 py-2">
                            <div class="px-1 pb-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Quick Switch Role (Demo)</div>
                            <div class="space-y-1">
                                @foreach (\App\Enums\UserRole::cases() as $demoRole)
                                    <form method="POST" action="{{ route('auth.switch-role') }}">
                                        @csrf
                                        <input type="hidden" name="role" value="{{ $demoRole->value }}">
                                        <button type="submit"
                                                class="flex w-full items-center justify-between rounded-lg px-2.5 py-1.5 text-xs transition {{ $authUser->role === $demoRole ? 'bg-indigo-50 font-semibold text-indigo-700' : 'text-slate-600 hover:bg-slate-50' }}">
                                            <span>{{ $demoRole->label() }}</span>
                                            @if ($authUser->role === $demoRole)
                                                <span class="text-[10px] text-indigo-600">Aktif</span>
                                            @endif
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="pt-1">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-rose-600 hover:bg-rose-50">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
                            Keluar (Logout)
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <main class="space-y-6 p-4 sm:p-6">
        @hasSection('actions')
            <div class="flex flex-wrap items-center justify-end gap-2">
                @yield('actions')
            </div>
        @endif

        @include('admin.partials.flash')

        @yield('content')
    </main>

    <footer class="px-6 pb-6 text-center text-xs text-slate-400">
        AutoInventory &amp; Reorder Alert System • Laravel {{ app()->version() }} • Login sebagai <strong class="text-slate-500">{{ $authUser->role->label() }}</strong>
    </footer>
</div>

@stack('scripts')
</body>
</html>
