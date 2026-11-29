<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Stok & Analisis Burn Rate ({{ $days }} Hari)</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; }
        }
    </style>
</head>
<body class="bg-slate-100 py-8 text-slate-900">
    <div class="mx-auto max-w-6xl px-4">
        <div class="no-print mb-6 flex items-center justify-between rounded-xl bg-slate-900 px-5 py-3.5 text-white shadow">
            <div class="text-sm font-medium">Laporan Ketersediaan Stok, Burn Rate & Prediksi Habis (DIR)</div>
            <div class="flex items-center gap-3">
                <a href="{{ route('inventory.dashboard', ['days' => $days]) }}" class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs text-slate-300 hover:bg-slate-800">
                    &larr; Kembali ke Dashboard
                </a>
                <button onclick="window.print()" class="rounded-lg bg-indigo-600 px-4 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500">
                    Cetak / Simpan PDF
                </button>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
            <div class="flex items-start justify-between border-b-2 border-slate-900 pb-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-900">LAPORAN ANALISIS INVENTARIS, BURN RATE & REORDER ALERT</h1>
                    <p class="text-xs text-slate-500">Rentang Analisis Konsumsi Harian: {{ $days }} Hari Terakhir</p>
                </div>
                <div class="text-right text-xs text-slate-600">
                    Dicetak pada: <strong>{{ $generatedAt->format('d M Y H:i:s') }}</strong>
                </div>
            </div>

            <table class="mt-6 w-full border-collapse text-left text-xs">
                <thead>
                    <tr class="border-y border-slate-900 bg-slate-50 uppercase text-slate-700">
                        <th class="py-2.5 px-2">SKU</th>
                        <th class="py-2.5 px-2">Nama Produk</th>
                        <th class="py-2.5 px-2">Supplier</th>
                        <th class="py-2.5 px-2 text-right">Stok Fisik</th>
                        <th class="py-2.5 px-2 text-right">Min Safety</th>
                        <th class="py-2.5 px-2 text-right">Reorder Qty</th>
                        <th class="py-2.5 px-2 text-right">Burn Rate / Hari</th>
                        <th class="py-2.5 px-2 text-right">DIR (Sisa Hari)</th>
                        <th class="py-2.5 px-2">Est. Habis</th>
                        <th class="py-2.5 px-2 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($products as $product)
                        <tr>
                            <td class="py-2.5 px-2 font-mono font-semibold">{{ $product->sku }}</td>
                            <td class="py-2.5 px-2 font-medium">{{ $product->name }}</td>
                            <td class="py-2.5 px-2">{{ $product->supplier?->name }}</td>
                            <td class="py-2.5 px-2 text-right font-mono font-bold">{{ number_format($product->current_stock) }} {{ $product->unit }}</td>
                            <td class="py-2.5 px-2 text-right font-mono">{{ number_format($product->min_safety_stock) }} {{ $product->unit }}</td>
                            <td class="py-2.5 px-2 text-right font-mono">{{ number_format($product->reorder_quantity) }} {{ $product->unit }}</td>
                            <td class="py-2.5 px-2 text-right font-mono">{{ number_format((float) $product->daily_burn_rate, 2) }} {{ $product->unit }}/hr</td>
                            <td class="py-2.5 px-2 text-right font-mono">{{ $product->days_inventory_remaining !== null ? number_format((float) $product->days_inventory_remaining, 1).' hr' : '∞' }}</td>
                            <td class="py-2.5 px-2">{{ $product->predicted_stockout_date ? $product->predicted_stockout_date->format('d M Y') : '-' }}</td>
                            <td class="py-2.5 px-2 text-center font-bold uppercase">{{ $product->stock_status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
