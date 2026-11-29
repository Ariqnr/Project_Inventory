@extends('layouts.admin')

@section('title', 'Dashboard')

@section('actions')
    <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 text-xs shadow-sm">
        @foreach ([7, 14, 30] as $daysOption)
            <a href="{{ route('inventory.dashboard', ['days' => $daysOption]) }}"
               class="rounded-md px-3 py-1.5 font-medium {{ $windowDays === $daysOption ? 'bg-indigo-600 text-white' : 'text-slate-500 hover:text-slate-800' }}">
                {{ $daysOption }} Hari
            </a>
        @endforeach
    </div>

    @can('run-inventory-scan')
        <form action="{{ route('inventory.scan') }}" method="POST">
            @csrf
            <input type="hidden" name="days" value="{{ $windowDays }}">
            <button class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                Scan Burn Rate
            </button>
        </form>
        <form action="{{ route('inventory.simulate') }}" method="POST">
            @csrf
            <button class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs font-semibold text-amber-700 hover:bg-amber-100">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/></svg>
                Simulasi Stok Kritis
            </button>
        </form>
    @endcan
@endsection

@section('content')
    <!-- Welcome banner -->
    <div class="rounded-2xl bg-gradient-to-r from-indigo-700 via-indigo-600 to-cyan-600 p-6 text-white shadow-lg">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold">Selamat datang, {{ auth()->user()->name }} 👋</h2>
                <p class="mt-1 text-sm text-indigo-100">{{ auth()->user()->role->description() }}</p>
            </div>
            <span class="rounded-full bg-white/15 px-3 py-1 text-xs font-semibold ring-1 ring-white/30">{{ auth()->user()->role->label() }}</span>
        </div>
    </div>

    <!-- Quick Access Modul Operasional Gudang -->
    <section class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <a href="{{ route('wms.inbound.index') }}" class="group flex items-start justify-between rounded-2xl border border-cyan-200 bg-gradient-to-br from-cyan-50/80 to-white p-4 shadow-sm transition hover:border-cyan-400 hover:shadow-md">
            <div>
                <span class="inline-flex rounded-md bg-cyan-600 px-2 py-0.5 text-[11px] font-bold text-white">Inbound Gudang</span>
                <h3 class="mt-2 text-sm font-bold text-slate-900 group-hover:text-cyan-700">Penerimaan Barang Produksi</h3>
                <p class="mt-1 text-xs text-slate-600">Scan barcode batch produksi berstatus <em>"Selesai Packing"</em> di Staging Area.</p>
            </div>
            <span class="rounded-full bg-cyan-100 px-2.5 py-1 font-mono text-xs font-bold text-cyan-800">{{ $inboundBatchCount ?? 0 }} Batch</span>
        </a>

        <a href="{{ route('wms.putaway.index') }}" class="group flex items-start justify-between rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50/80 to-white p-4 shadow-sm transition hover:border-amber-400 hover:shadow-md">
            <div>
                <span class="inline-flex rounded-md bg-amber-600 px-2 py-0.5 text-[11px] font-bold text-white">Putaway Rak/Bin</span>
                <h3 class="mt-2 text-sm font-bold text-slate-900 group-hover:text-amber-700">Alokasi Lokasi Rak (Putaway)</h3>
                <p class="mt-1 text-xs text-slate-600">Pemetaan koordinat rak (Lorong, Rak, Tingkat) &amp; rekomendasi rak kosong terdekat.</p>
            </div>
            <span class="rounded-full bg-amber-100 px-2.5 py-1 font-mono text-xs font-bold text-amber-800">{{ $putawayQueueCount ?? 0 }} Antrean</span>
        </a>

        <a href="{{ route('wms.outbound.index') }}" class="group flex items-start justify-between rounded-2xl border border-teal-200 bg-gradient-to-br from-teal-50/80 to-white p-4 shadow-sm transition hover:border-teal-400 hover:shadow-md">
            <div>
                <span class="inline-flex rounded-md bg-teal-600 px-2 py-0.5 text-[11px] font-bold text-white">Outbound &amp; Picking</span>
                <h3 class="mt-2 text-sm font-bold text-slate-900 group-hover:text-teal-700">Pengeluaran Barang / Picking</h3>
                <p class="mt-1 text-xs text-slate-600">Instruksi Picking List Surat Jalan/DO, validasi scan SKU &amp; Lapor Selisih Stok.</p>
            </div>
            <span class="rounded-full bg-teal-100 px-2.5 py-1 font-mono text-xs font-bold text-teal-800">{{ $outboundPickingCount ?? 0 }} DO Aktif</span>
        </a>
    </section>

    <!-- KPI cards -->
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @php
            $cards = [
                ['label' => 'Total SKU', 'value' => number_format($metrics['total_products']), 'sub' => number_format($metrics['total_stock_units']).' unit • Rp '.number_format($metrics['total_inventory_value'], 0, ',', '.'), 'color' => 'indigo', 'icon' => 'M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z'],
                ['label' => 'Stok Kritis', 'value' => $metrics['low_stock_count'], 'sub' => $metrics['warning_dir_count'].' SKU DIR warning', 'color' => 'rose', 'icon' => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z'],
                ['label' => 'Draf PO Menunggu', 'value' => $metrics['draft_po_count'], 'sub' => $metrics['approved_po_count'].' PO approved / dikirim', 'color' => 'amber', 'icon' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z'],
                ['label' => 'Rata-rata Burn Rate', 'value' => number_format($metrics['avg_daily_burn_rate'], 2), 'sub' => 'unit/SKU/hari ('.$windowDays.' hari)', 'color' => 'cyan', 'icon' => 'M15.362 5.214A8.252 8.252 0 0112 21 8.25 8.25 0 016.038 7.048 8.287 8.287 0 009 9.6a8.983 8.983 0 013.361-6.867 8.21 8.21 0 003 2.48z'],
            ];
            $palette = [
                'indigo' => 'bg-indigo-50 text-indigo-600',
                'rose' => 'bg-rose-50 text-rose-600',
                'amber' => 'bg-amber-50 text-amber-600',
                'cyan' => 'bg-cyan-50 text-cyan-600',
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $card['label'] }}</div>
                        <div class="mt-2 text-3xl font-bold text-slate-900">{{ $card['value'] }}</div>
                    </div>
                    <span class="rounded-xl p-2.5 {{ $palette[$card['color']] }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $card['icon'] }}"/></svg>
                    </span>
                </div>
                <div class="mt-3 text-xs text-slate-500">{{ $card['sub'] }}</div>
            </div>
        @endforeach
    </section>

    <!-- Charts -->
    <section class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Tren Mutasi Harian (14 Hari)</h3>
            <p class="mb-4 text-xs text-slate-500">Barang masuk (IN) vs keluar (OUT)</p>
            <div class="h-64"><canvas id="dailyTrendChart"></canvas></div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Stok Fisik vs Safety Stock & Burn Rate</h3>
            <p class="mb-4 text-xs text-slate-500">Deteksi produk yang mendekati ambang minimum</p>
            <div class="h-64"><canvas id="productStockChart"></canvas></div>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <!-- Critical products -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Produk Perlu Perhatian</h3>
                    <p class="text-xs text-slate-500">Kritis (≤ safety stock) atau DIR mendekati lead time</p>
                </div>
                <a href="{{ route('products.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-500">Lihat semua →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Produk</th>
                            <th class="px-4 py-3 text-right">Stok / Safety</th>
                            <th class="px-4 py-3 text-right">Burn Rate</th>
                            <th class="px-4 py-3 text-right">DIR</th>
                            <th class="px-5 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($criticalProducts as $product)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <div class="font-mono text-xs font-semibold text-indigo-600">{{ $product->sku }}</div>
                                    <div class="font-medium text-slate-800">{{ $product->name }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-mono">
                                    <span class="font-bold {{ $product->isBelowSafetyStock() ? 'text-rose-600' : 'text-slate-800' }}">{{ $product->current_stock }}</span>
                                    <span class="text-slate-400">/ {{ $product->min_safety_stock }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-slate-600">{{ number_format((float) $product->daily_burn_rate, 2) }}/hr</td>
                                <td class="px-4 py-3 text-right font-mono font-semibold {{ ($product->days_inventory_remaining ?? 99) <= 5 ? 'text-rose-600' : 'text-amber-600' }}">
                                    {{ $product->days_inventory_remaining !== null ? number_format((float) $product->days_inventory_remaining, 1).' hr' : '∞' }}
                                </td>
                                <td class="px-5 py-3 text-center">
                                    @include('admin.partials.stock-status', ['status' => $product->stock_status])
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-8 text-center text-sm text-slate-400">Semua stok dalam kondisi aman 🎉</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Draft POs -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Draf PO Menunggu Otorisasi</h3>
                    <p class="text-xs text-slate-500">Diterbitkan otomatis oleh sistem</p>
                </div>
                <a href="{{ route('purchase-orders.index', ['status' => 'draft']) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-500">Semua →</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($draftPurchaseOrders as $po)
                    <div class="p-4">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-sm font-semibold text-slate-900">{{ $po->po_number }}</span>
                            <span class="font-mono text-sm font-bold text-emerald-600">Rp {{ number_format((float) $po->total_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="mt-0.5 text-xs text-slate-500">{{ $po->supplier?->name }} • {{ $po->items->count() }} item</div>
                        @can('approve-purchase-orders')
                            <form action="{{ route('purchase-orders.approve', $po) }}" method="POST" class="mt-2.5">
                                @csrf
                                <button class="w-full rounded-lg bg-emerald-600 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500">✓ 1-Klik Approve</button>
                            </form>
                        @else
                            <div class="mt-2.5 rounded-lg bg-slate-50 py-1.5 text-center text-[11px] text-slate-500">Menunggu otorisasi Supervisor</div>
                        @endcan
                    </div>
                @empty
                    <div class="p-6 text-center text-sm text-slate-400">Tidak ada draf PO.</div>
                @endforelse
            </div>
        </div>
    </section>

    <!-- Recent movements -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h3 class="text-sm font-semibold text-slate-900">Mutasi Stok Terbaru</h3>
            <a href="{{ route('stock-movements.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-500">Riwayat lengkap →</a>
        </div>
        <div class="grid grid-cols-1 divide-y divide-slate-100 md:grid-cols-2 md:divide-y-0">
            @forelse ($recentMovements as $movement)
                <div class="flex items-center justify-between border-slate-100 px-5 py-3 text-sm md:border-b">
                    <div class="flex items-center gap-3">
                        @include('admin.partials.movement-type', ['type' => $movement->type])
                        <div>
                            <div class="font-medium text-slate-800">{{ $movement->product?->name }}</div>
                            <div class="text-xs text-slate-500">{{ $movement->reference_note ?? '-' }} • {{ $movement->created_at?->diffForHumans() }}</div>
                        </div>
                    </div>
                    <div class="font-mono font-bold {{ $movement->type === 'in' ? 'text-emerald-600' : 'text-rose-600' }}">
                        {{ $movement->type === 'in' ? '+' : '−' }}{{ number_format($movement->quantity) }}
                    </div>
                </div>
            @empty
                <div class="p-6 text-center text-sm text-slate-400">Belum ada mutasi.</div>
            @endforelse
        </div>
    </section>
@endsection

@push('scripts')
<script>
    const trendData = @json($trendData);
    const chartProducts = @json($chartProducts);
    Chart.defaults.color = '#64748b';
    Chart.defaults.borderColor = 'rgba(226, 232, 240, 0.9)';
    Chart.defaults.font.family = 'Inter';

    new Chart(document.getElementById('dailyTrendChart'), {
        type: 'line',
        data: {
            labels: trendData.labels,
            datasets: [
                { label: 'OUT (Keluar)', data: trendData.out, borderColor: '#f43f5e', backgroundColor: 'rgba(244,63,94,.12)', fill: true, tension: .35, borderWidth: 2.5 },
                { label: 'IN (Masuk)', data: trendData.in, borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,.10)', fill: true, tension: .35, borderWidth: 2 },
            ],
        },
        options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, scales: { y: { beginAtZero: true } } },
    });

    new Chart(document.getElementById('productStockChart'), {
        type: 'bar',
        data: {
            labels: chartProducts.labels,
            datasets: [
                { label: 'Stok', data: chartProducts.current_stocks, backgroundColor: 'rgba(99,102,241,.85)', borderRadius: 6 },
                { label: 'Safety Stock', data: chartProducts.safety_stocks, backgroundColor: 'rgba(244,63,94,.7)', borderRadius: 6 },
                { label: 'Burn Rate/hari', data: chartProducts.burn_rates, type: 'line', borderColor: '#06b6d4', backgroundColor: '#06b6d4', tension: .3, borderWidth: 2 },
            ],
        },
        options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, scales: { y: { beginAtZero: true } } },
    });
</script>
@endpush
