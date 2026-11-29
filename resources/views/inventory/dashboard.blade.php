<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950 text-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AutoInventory &amp; Reorder Alert System — Laravel + MySQL</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
    </style>
</head>
<body class="min-h-full bg-slate-950 text-slate-100 antialiased selection:bg-indigo-500 selection:text-white">

    <!-- Top Navigation Bar -->
    <header class="sticky top-0 z-30 border-b border-slate-800/80 bg-slate-950/90 backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-cyan-500 shadow-lg shadow-indigo-500/20">
                    <svg class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-lg font-bold tracking-tight text-white">AutoInventory &amp; Reorder Alert</h1>
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2.5 py-0.5 text-xs font-medium text-emerald-400 ring-1 ring-inset ring-emerald-500/20">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            Atomic Lock Active
                        </span>
                    </div>
                    <p class="text-xs text-slate-400">Real-Time Burn Rate Engine • Days Inventory Remaining (DIR) • Autonomous Draft PO Generator</p>
                </div>
            </div>

            <!-- Action Controls -->
            <div class="flex flex-wrap items-center gap-2">
                <!-- Window Filter -->
                <div class="inline-flex rounded-lg border border-slate-800 bg-slate-900 p-0.5 text-xs">
                    @foreach ([7 => '7 Hari', 14 => '14 Hari', 30 => '30 Hari'] as $daysOption => $label)
                        <a href="{{ route('inventory.dashboard', ['days' => $daysOption]) }}"
                           class="rounded-md px-2.5 py-1.5 font-medium transition {{ $windowDays === $daysOption ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-slate-200' }}">
                            Burn Rate {{ $label }}
                        </a>
                    @endforeach
                </div>

                <!-- Scan Burn Rate Command Trigger -->
                <form action="{{ route('inventory.scan') }}" method="POST" class="inline">
                    @csrf
                    <input type="hidden" name="days" value="{{ $windowDays }}">
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-500/40 bg-indigo-500/10 px-3 py-2 text-xs font-semibold text-indigo-300 transition hover:bg-indigo-500/20">
                        <svg class="h-4 w-4 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                        Scan Burn Rate (CLI)
                    </button>
                </form>

                <!-- Simulate Low Stock Trigger -->
                <form action="{{ route('inventory.simulate') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-xs font-semibold text-amber-300 transition hover:bg-amber-500/20">
                        <svg class="h-4 w-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                        </svg>
                        Simulasi Stok Kritis
                    </button>
                </form>

                <!-- Export Buttons -->
                <a href="{{ route('exports.stock.csv', ['days' => $windowDays]) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-700 bg-slate-800/80 px-3 py-2 text-xs font-medium text-slate-200 transition hover:bg-slate-700">
                    <svg class="h-4 w-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    CSV Stok
                </a>
                <a href="{{ route('exports.stock.print', ['days' => $windowDays]) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-700 bg-slate-800/80 px-3 py-2 text-xs font-medium text-slate-200 transition hover:bg-slate-700">
                    <svg class="h-4 w-4 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z" />
                    </svg>
                    PDF Laporan
                </a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">

        <!-- Flash Messages -->
        @if (session('success'))
            <div class="flex items-start gap-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-sm text-emerald-200 shadow-lg">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="flex-1">{{ session('success') }}</div>
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-start gap-3 rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-200 shadow-lg">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
                <div class="flex-1">{{ session('error') }}</div>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-200">
                <p class="font-semibold text-rose-300">Terdapat kesalahan input:</p>
                <ul class="mt-1 list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- KPI Summary Cards -->
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total SKU & Fisik</span>
                    <span class="rounded-lg bg-indigo-500/10 p-2 text-indigo-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                        </svg>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-bold text-white">{{ number_format($metrics['total_products']) }}</span>
                    <span class="text-xs text-slate-400">SKU ({{ number_format($metrics['total_stock_units']) }} unit)</span>
                </div>
                <p class="mt-2 text-xs text-slate-400">
                    Nilai Inventaris: <span class="font-semibold text-slate-200">Rp {{ number_format($metrics['total_inventory_value'], 0, ',', '.') }}</span>
                </p>
            </div>

            <div class="rounded-2xl border {{ $metrics['low_stock_count'] > 0 ? 'border-rose-500/40 bg-rose-950/20' : 'border-slate-800 bg-slate-900/70' }} p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-rose-300">Stok Kritis (&le; Safety Stock)</span>
                    <span class="rounded-lg bg-rose-500/15 p-2 text-rose-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-bold {{ $metrics['low_stock_count'] > 0 ? 'text-rose-400' : 'text-emerald-400' }}">
                        {{ $metrics['low_stock_count'] }}
                    </span>
                    <span class="text-xs text-slate-400">SKU butuh restock segera</span>
                </div>
                <p class="mt-2 text-xs text-slate-400">
                    Mendekati Lead Time (DIR Warning): <span class="font-semibold text-amber-300">{{ $metrics['warning_dir_count'] }} SKU</span>
                </p>
            </div>

            <div class="rounded-2xl border {{ $metrics['draft_po_count'] > 0 ? 'border-amber-500/40 bg-amber-950/15' : 'border-slate-800 bg-slate-900/70' }} p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-amber-300">Draf PO Otomatis (Draft)</span>
                    <span class="rounded-lg bg-amber-500/15 p-2 text-amber-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-bold text-amber-400">{{ $metrics['draft_po_count'] }}</span>
                    <span class="text-xs text-slate-400">menunggu 1-klik otorisasi</span>
                </div>
                <p class="mt-2 text-xs text-slate-400">
                    PO Approved / Dikirim: <span class="font-semibold text-cyan-300">{{ $metrics['approved_po_count'] }} dokumen</span>
                </p>
            </div>

            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Rata-Rata Burn Rate</span>
                    <span class="rounded-lg bg-cyan-500/10 p-2 text-cyan-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.362 5.214A8.252 8.252 0 0112 21 8.25 8.25 0 016.038 7.048 8.287 8.287 0 009 9.6a8.983 8.983 0 013.361-6.867 8.21 8.21 0 003 2.48z" />
                        </svg>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-bold text-cyan-400">{{ number_format($metrics['avg_daily_burn_rate'], 2) }}</span>
                    <span class="text-xs text-slate-400">unit / SKU / hari</span>
                </div>
                <p class="mt-2 text-xs text-slate-400">
                    Kalkulasi agregasi MySQL ({{ $windowDays }} hari terakhir)
                </p>
            </div>
        </section>

        <!-- Charts Row -->
        <section class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Daily Consumption Trend -->
            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-white">Tren Transaksi Keluar-Masuk Harian (14 Hari Terakhir)</h2>
                        <p class="text-xs text-slate-400">Agregasi `stock_movements` berindeks `created_at` & `type` (`in` vs `out`)</p>
                    </div>
                    <span class="rounded-md bg-slate-800 px-2.5 py-1 font-mono text-xs text-slate-300">SUM(quantity)</span>
                </div>
                <div class="h-64">
                    <canvas id="dailyTrendChart"></canvas>
                </div>
            </div>

            <!-- Stock vs Safety Stock & Burn Rate Chart -->
            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-white">Perbandingan Stok Fisik vs Safety Stock & Burn Rate</h2>
                        <p class="text-xs text-slate-400">Deteksi visual produk yang mendekati atau melewati ambang batas minimum</p>
                    </div>
                    <span class="rounded-md bg-slate-800 px-2.5 py-1 font-mono text-xs text-slate-300">lockForUpdate()</span>
                </div>
                <div class="h-64">
                    <canvas id="productStockChart"></canvas>
                </div>
            </div>
        </section>

        <!-- Real-Time Stock Transaction Ingest + New Product Form -->
        <section class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Transaction Form -->
            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5 lg:col-span-2">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-white">Input Transaksi Gudang Real-Time (Atomic MySQL Transaction)</h2>
                        <p class="text-xs text-slate-400">Menggunakan `DB::transaction` + `Product::lockForUpdate()`. Otomatis memicu `StockThresholdReached` jika stok &le; Safety Stock.</p>
                    </div>
                </div>

                <form action="{{ route('inventory.movements.store') }}" method="POST" class="grid grid-cols-1 gap-4 sm:grid-cols-12">
                    @csrf
                    <div class="sm:col-span-5">
                        <label class="mb-1.5 block text-xs font-medium text-slate-300">Pilih Produk (SKU)</label>
                        <select name="product_id" required
                                class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
                            @foreach ($products as $prod)
                                <option value="{{ $prod->id }}">
                                    [{{ $prod->sku }}] {{ $prod->name }} — Stok: {{ $prod->current_stock }} {{ $prod->unit }} (Min: {{ $prod->min_safety_stock }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-medium text-slate-300">Tipe Mutasi</label>
                        <select name="type" required
                                class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
                            <option value="out">OUT (Keluar)</option>
                            <option value="in">IN (Masuk)</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-medium text-slate-300">Kuantitas</label>
                        <input type="number" name="quantity" min="1" value="10" required
                               class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div class="sm:col-span-3">
                        <label class="mb-1.5 block text-xs font-medium text-slate-300">Catatan Referensi</label>
                        <input type="text" name="reference_note" placeholder="Contoh: SO-2026-089"
                               class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div class="sm:col-span-12 flex items-center justify-end gap-3 pt-1">
                        <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-600/25 transition hover:bg-indigo-500">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            Proses Transaksi Stok
                        </button>
                    </div>
                </form>
            </div>

            <!-- Quick Add Product Form -->
            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
                <h2 class="text-base font-semibold text-white">Tambah SKU Produk Baru</h2>
                <p class="mb-4 text-xs text-slate-400">Daftarkan produk beserta ambang `min_safety_stock` & `reorder_quantity`.</p>

                <form action="{{ route('inventory.products.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="mb-1 block text-xs text-slate-400">Kode SKU</label>
                            <input type="text" name="sku" placeholder="SKU-ELC-099" required
                                   class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-1.5 text-xs text-white focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-400">Satuan & Harga (Rp)</label>
                            <div class="flex gap-1.5">
                                <input type="text" name="unit" value="pcs" required
                                       class="w-16 rounded-lg border border-slate-700 bg-slate-950 px-2 py-1.5 text-xs text-white focus:border-indigo-500 focus:outline-none">
                                <input type="number" name="unit_price" value="75000" min="0" required
                                       class="w-full rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-xs text-white focus:border-indigo-500 focus:outline-none">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs text-slate-400">Nama Produk</label>
                        <input type="text" name="name" placeholder="Sensor Proximity Induktif M12" required
                               class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-1.5 text-xs text-white focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="mb-1 block text-xs text-slate-400">Stok Awal</label>
                            <input type="number" name="current_stock" value="25" min="0" required
                                   class="w-full rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-xs text-white">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-400">Safety Stock</label>
                            <input type="number" name="min_safety_stock" value="15" min="0" required
                                   class="w-full rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-xs text-white">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-400">Reorder Qty</label>
                            <input type="number" name="reorder_quantity" value="50" min="1" required
                                   class="w-full rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-xs text-white">
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs text-slate-400">Supplier Utama</label>
                        <select name="supplier_id" required
                                class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-1.5 text-xs text-white">
                            @foreach ($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->name }} (Lead Time: {{ $sup->lead_time_days }} hr)</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit"
                            class="w-full rounded-xl border border-slate-700 bg-slate-800 py-2 text-xs font-semibold text-white transition hover:bg-slate-700">
                        + Simpan Produk Baru
                    </button>
                </form>
            </div>
        </section>

        <!-- Main Inventory Table (Burn Rate & Days Inventory Remaining) -->
        <section class="rounded-2xl border border-slate-800 bg-slate-900/70 overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-800 px-6 py-4">
                <div>
                    <h2 class="text-base font-semibold text-white">Matriks Ketersediaan Stok, Burn Rate & Prediksi Sisa Hari (DIR)</h2>
                    <p class="text-xs text-slate-400">Dioptimasi dengan Eager Loading (`Product::with('supplier')`) dan subquery agregasi tanpa N+1 query.</p>
                </div>
                <div class="flex items-center gap-2 text-xs">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-500/10 px-2.5 py-1 text-rose-300 ring-1 ring-rose-500/30">
                        <span class="h-2 w-2 rounded-full bg-rose-400"></span> Kritis (&le; Safety Stock)
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/10 px-2.5 py-1 text-amber-300 ring-1 ring-amber-500/30">
                        <span class="h-2 w-2 rounded-full bg-amber-400"></span> Warning (DIR Rendah)
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-2.5 py-1 text-emerald-300 ring-1 ring-emerald-500/30">
                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span> Aman
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-800 bg-slate-950/60 text-xs uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-5 py-3.5">SKU & Produk</th>
                            <th class="px-4 py-3.5">Supplier</th>
                            <th class="px-4 py-3.5 text-right">Stok Fisik</th>
                            <th class="px-4 py-3.5 text-right">Min Safety</th>
                            <th class="px-4 py-3.5 text-right">Reorder Qty</th>
                            <th class="px-4 py-3.5 text-right">Burn Rate (7H / {{ $windowDays }}H)</th>
                            <th class="px-4 py-3.5 text-right">DIR (Sisa Hari)</th>
                            <th class="px-4 py-3.5">Prediksi Habis</th>
                            <th class="px-5 py-3.5 text-center">Status & Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/70">
                        @forelse ($products as $product)
                            @php
                                $isCritical = $product->current_stock <= $product->min_safety_stock;
                                $isWarning = !$isCritical && $product->stock_status === 'warning';
                                $ratio = $product->min_safety_stock > 0
                                    ? min(100, round(($product->current_stock / ($product->min_safety_stock * 2)) * 100))
                                    : 100;
                            @endphp
                            <tr class="transition hover:bg-slate-800/40 {{ $isCritical ? 'bg-rose-950/15' : '' }}">
                                <td class="px-5 py-3.5">
                                    <div class="font-mono text-xs font-semibold text-indigo-400">{{ $product->sku }}</div>
                                    <div class="font-medium text-white">{{ $product->name }}</div>
                                    <div class="text-xs text-slate-400">Rp {{ number_format((float) $product->unit_price, 0, ',', '.') }} / {{ $product->unit }}</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="text-slate-200 font-medium">{{ $product->supplier?->name ?? '-' }}</div>
                                    <div class="text-xs text-slate-400">Lead Time: {{ $product->supplier?->lead_time_days ?? 3 }} hari</div>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="font-mono text-base font-bold {{ $isCritical ? 'text-rose-400' : 'text-white' }}">
                                        {{ number_format($product->current_stock) }} <span class="text-xs font-normal text-slate-400">{{ $product->unit }}</span>
                                    </div>
                                    <div class="mt-1 h-1.5 w-24 ml-auto overflow-hidden rounded-full bg-slate-800">
                                        <div class="h-full rounded-full {{ $isCritical ? 'bg-rose-500' : ($isWarning ? 'bg-amber-400' : 'bg-emerald-500') }}"
                                             style="width: {{ $ratio }}%"></div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono text-slate-300">
                                    {{ number_format($product->min_safety_stock) }} {{ $product->unit }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono text-slate-300">
                                    +{{ number_format($product->reorder_quantity) }} {{ $product->unit }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono">
                                    <span class="text-slate-300">{{ number_format((float) $product->burn_rate_7d, 2) }}</span>
                                    <span class="text-slate-500">/</span>
                                    <span class="font-semibold text-cyan-400">{{ number_format((float) $product->daily_burn_rate, 2) }}</span>
                                    <div class="text-[11px] text-slate-400">{{ $product->unit }}/hari</div>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono">
                                    @if ($product->days_inventory_remaining !== null)
                                        <span class="text-base font-bold {{ $product->days_inventory_remaining <= 5 ? 'text-rose-400' : ($product->days_inventory_remaining <= 10 ? 'text-amber-300' : 'text-emerald-400') }}">
                                            {{ number_format((float) $product->days_inventory_remaining, 1) }}
                                        </span>
                                        <span class="text-xs text-slate-400">hari</span>
                                    @else
                                        <span class="text-sm text-slate-400">&infin; (Stabil)</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    @if ($product->predicted_stockout_date)
                                        <div class="font-medium text-slate-200">{{ $product->predicted_stockout_date->format('d M Y') }}</div>
                                        <div class="text-slate-400">{{ $product->predicted_stockout_date->diffForHumans() }}</div>
                                    @else
                                        <span class="text-slate-500">Tidak ada konsumsi</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    @if ($isCritical)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-rose-500/15 px-2.5 py-1 text-xs font-semibold text-rose-300 ring-1 ring-inset ring-rose-500/30">
                                            REORDER TRIGGERED
                                        </span>
                                    @elseif ($isWarning)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-500/15 px-2.5 py-1 text-xs font-semibold text-amber-300 ring-1 ring-inset ring-amber-500/30">
                                            DIR WARNING
                                        </span>
                                    @else
                                        <div class="flex items-center justify-center gap-2">
                                            <span class="inline-flex items-center rounded-full bg-emerald-500/10 px-2.5 py-1 text-xs font-medium text-emerald-400 ring-1 ring-inset ring-emerald-500/20">
                                                OPTIMAL
                                            </span>
                                            <form action="{{ route('inventory.simulate') }}" method="POST" title="Simulasikan lonjakan keluar hingga menyentuh Safety Stock">
                                                @csrf
                                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                                <button type="submit" class="rounded-lg border border-slate-700 bg-slate-800 px-2 py-1 text-[11px] text-slate-300 hover:border-amber-500/50 hover:text-amber-300">
                                                    Uji Trigger
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-8 text-center text-slate-400">Belum ada data produk.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Auto Purchase Orders & Activity Logs -->
        <section class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Purchase Orders List (7 cols) -->
            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 overflow-hidden lg:col-span-7">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 px-6 py-4">
                    <div>
                        <h2 class="text-base font-semibold text-white">Daftar Purchase Order (Otomatisasi Draf & Otorisasi)</h2>
                        <p class="text-xs text-slate-400">Draf PO wajib berstatus `draft` dan membutuhkan 1-klik verifikasi Supervisor/Manager.</p>
                    </div>
                    <a href="{{ route('exports.po.csv') }}"
                       class="inline-flex items-center gap-1 rounded-lg border border-slate-700 bg-slate-800 px-2.5 py-1.5 text-xs font-medium text-slate-200 hover:bg-slate-700">
                        Unduh CSV PO
                    </a>
                </div>

                <div class="divide-y divide-slate-800/70">
                    @forelse ($purchaseOrders as $po)
                        @php
                            $statusColors = [
                                'draft' => 'bg-amber-500/15 text-amber-300 ring-amber-500/30',
                                'approved' => 'bg-cyan-500/15 text-cyan-300 ring-cyan-500/30',
                                'sent' => 'bg-indigo-500/15 text-indigo-300 ring-indigo-500/30',
                                'completed' => 'bg-emerald-500/15 text-emerald-300 ring-emerald-500/30',
                                'cancelled' => 'bg-slate-700/40 text-slate-400 ring-slate-600/30',
                            ];
                        @endphp
                        <div class="p-5 transition hover:bg-slate-800/30">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2.5">
                                        <span class="font-mono text-sm font-bold text-white">{{ $po->po_number }}</span>
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase ring-1 ring-inset {{ $statusColors[$po->status] ?? '' }}">
                                            {{ $po->status }}
                                        </span>
                                        <span class="text-xs text-slate-400">{{ $po->created_at?->format('d M Y H:i') }}</span>
                                    </div>
                                    <p class="mt-1 text-sm font-medium text-slate-200">
                                        Supplier: <span class="text-indigo-300">{{ $po->supplier?->name }}</span>
                                    </p>
                                    @if ($po->notes)
                                        <p class="mt-0.5 text-xs text-slate-400">{{ $po->notes }}</p>
                                    @endif
                                </div>

                                <div class="text-right">
                                    <div class="text-xs text-slate-400">Total Nilai PO</div>
                                    <div class="font-mono text-base font-bold text-emerald-400">
                                        Rp {{ number_format((float) $po->total_amount, 0, ',', '.') }}
                                    </div>
                                </div>
                            </div>

                            <!-- PO Items -->
                            <div class="mt-3 rounded-xl border border-slate-800/90 bg-slate-950/60 px-3.5 py-2.5">
                                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Rincian Item Reorder:</div>
                                <div class="space-y-1">
                                    @foreach ($po->items as $item)
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="text-slate-200">
                                                <span class="font-mono text-indigo-400">{{ $item->product?->sku }}</span> — {{ $item->product?->name }}
                                            </span>
                                            <span class="font-mono text-slate-300">
                                                {{ number_format($item->quantity) }} {{ $item->product?->unit }} &times; Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}
                                                = <strong class="text-white">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</strong>
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- PO Action Buttons -->
                            <div class="mt-3.5 flex flex-wrap items-center justify-between gap-2">
                                <a href="{{ route('purchase-orders.document', $po) }}" target="_blank"
                                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-700 bg-slate-800 px-3 py-1.5 text-xs font-medium text-slate-200 hover:bg-slate-700">
                                    <svg class="h-3.5 w-3.5 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                    </svg>
                                    Cetak / PDF Dokumen PO
                                </a>

                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($po->status === 'draft')
                                        <form action="{{ route('purchase-orders.approve', $po) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-500">
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                                </svg>
                                                1-Klik Otorisasi Supervisor (Approve)
                                            </button>
                                        </form>
                                        <form action="{{ route('purchase-orders.cancel', $po) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="rounded-lg border border-rose-500/30 bg-rose-500/10 px-2.5 py-1.5 text-xs font-medium text-rose-300 hover:bg-rose-500/20">
                                                Batalkan
                                            </button>
                                        </form>
                                    @elseif ($po->status === 'approved')
                                        <form action="{{ route('purchase-orders.send', $po) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="rounded-lg border border-indigo-500/40 bg-indigo-500/15 px-3 py-1.5 text-xs font-semibold text-indigo-300 hover:bg-indigo-500/25">
                                                Kirim ke Supplier
                                            </button>
                                        </form>
                                        <form action="{{ route('purchase-orders.complete', $po) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1 rounded-lg bg-cyan-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-cyan-500">
                                                Terima Barang & Restock Gudang
                                            </button>
                                        </form>
                                    @elseif ($po->status === 'sent')
                                        <form action="{{ route('purchase-orders.complete', $po) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1 rounded-lg bg-cyan-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-cyan-500">
                                                Terima Barang & Restock Gudang
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-sm text-slate-400">
                            Belum ada Purchase Order yang diterbitkan.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Right Column: Low Stock Alerts & Recent Stock Movements (5 cols) -->
            <div class="space-y-6 lg:col-span-5">
                <!-- Notifications Feed -->
                <div class="rounded-2xl border border-slate-800 bg-slate-900/70 overflow-hidden">
                    <div class="border-b border-slate-800 px-5 py-4">
                        <h2 class="text-sm font-semibold text-white">Notifikasi Peringatan Stok (`LowStockAlertNotification`)</h2>
                        <p class="text-xs text-slate-400">Log event `StockThresholdReached` yang dikirim ke Supervisor/Admin</p>
                    </div>
                    <div class="divide-y divide-slate-800/60 max-h-80 overflow-y-auto">
                        @forelse ($recentNotifications as $notif)
                            @php
                                $data = $notif->data;
                            @endphp
                            <div class="p-4 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-mono font-semibold text-rose-400">{{ $data['sku'] ?? 'ALERT' }}</span>
                                    <span class="text-slate-500">{{ $notif->created_at?->diffForHumans() }}</span>
                                </div>
                                <p class="mt-1 text-slate-200">{{ $data['message'] ?? 'Peringatan stok minimum tercapai.' }}</p>
                                @if (!empty($data['po_number']))
                                    <div class="mt-1.5 inline-flex items-center gap-1.5 rounded bg-amber-500/10 px-2 py-0.5 font-mono text-[11px] text-amber-300">
                                        Auto Draft PO: {{ $data['po_number'] }}
                                        @if (isset($data['days_inventory_remaining']))
                                            • DIR: {{ $data['days_inventory_remaining'] }} hr
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="p-6 text-center text-xs text-slate-400">
                                Belum ada notifikasi peringatan stok rendah.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Recent Stock Movements -->
                <div class="rounded-2xl border border-slate-800 bg-slate-900/70 overflow-hidden">
                    <div class="border-b border-slate-800 px-5 py-4">
                        <h2 class="text-sm font-semibold text-white">Riwayat Mutasi Barang Terbaru (`stock_movements`)</h2>
                        <p class="text-xs text-slate-400">15 transaksi terakhir diurutkan berdasarkan indeks `created_at`</p>
                    </div>
                    <div class="divide-y divide-slate-800/60 max-h-96 overflow-y-auto">
                        @forelse ($recentMovements as $mov)
                            <div class="flex items-center justify-between px-5 py-3 text-xs">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center rounded px-1.5 py-0.5 font-mono text-[10px] font-bold uppercase {{ $mov->type === 'in' ? 'bg-emerald-500/15 text-emerald-400' : 'bg-rose-500/15 text-rose-400' }}">
                                            {{ $mov->type }}
                                        </span>
                                        <span class="font-medium text-slate-200">{{ $mov->product?->name }}</span>
                                        <span class="font-mono text-slate-400">({{ $mov->product?->sku }})</span>
                                    </div>
                                    <div class="mt-0.5 text-slate-400">
                                        {{ $mov->reference_note ?? '-' }} • {{ $mov->created_at?->format('d M Y H:i') }}
                                    </div>
                                </div>
                                <div class="font-mono text-sm font-bold {{ $mov->type === 'in' ? 'text-emerald-400' : 'text-rose-400' }}">
                                    {{ $mov->type === 'in' ? '+' : '-' }}{{ number_format($mov->quantity) }}
                                </div>
                            </div>
                        @empty
                            <div class="p-6 text-center text-xs text-slate-400">
                                Belum ada riwayat mutasi stok.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="mt-12 border-t border-slate-800/80 py-6 text-center text-xs text-slate-500">
        AutoInventory & Reorder Alert System • Laravel {{ app()->version() }} + MySQL InnoDB • Atomic Row Locking (`lockForUpdate`) & Autonomous PO Pipeline
    </footer>

    <!-- Chart.js Initialization -->
    <script>
        const trendData = @json($trendData);
        const chartProducts = @json($chartProducts);

        Chart.defaults.color = '#94a3b8';
        Chart.defaults.borderColor = 'rgba(51, 65, 85, 0.5)';

        // 1. Daily IN vs OUT Trend Chart
        const trendCtx = document.getElementById('dailyTrendChart');
        if (trendCtx) {
            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: trendData.labels,
                    datasets: [
                        {
                            label: 'Barang Keluar (OUT / Burn)',
                            data: trendData.out,
                            borderColor: '#f43f5e',
                            backgroundColor: 'rgba(244, 63, 94, 0.15)',
                            borderWidth: 2.5,
                            fill: true,
                            tension: 0.35
                        },
                        {
                            label: 'Barang Masuk (IN / Restock)',
                            data: trendData.in,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.12)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.35
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11 } } }
                    },
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });
        }

        // 2. Product Stock vs Safety Stock & Burn Rate Chart
        const stockCtx = document.getElementById('productStockChart');
        if (stockCtx) {
            new Chart(stockCtx, {
                type: 'bar',
                data: {
                    labels: chartProducts.labels,
                    datasets: [
                        {
                            label: 'Stok Saat Ini',
                            data: chartProducts.current_stocks,
                            backgroundColor: 'rgba(99, 102, 241, 0.8)',
                            borderRadius: 6
                        },
                        {
                            label: 'Min Safety Stock',
                            data: chartProducts.safety_stocks,
                            backgroundColor: 'rgba(244, 63, 94, 0.75)',
                            borderRadius: 6
                        },
                        {
                            label: 'Burn Rate Harian',
                            data: chartProducts.burn_rates,
                            type: 'line',
                            borderColor: '#22d3ee',
                            backgroundColor: '#22d3ee',
                            borderWidth: 2,
                            tension: 0.3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11 } } }
                    },
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });
        }
    </script>
</body>
</html>
