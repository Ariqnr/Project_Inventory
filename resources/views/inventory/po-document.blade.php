<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Order {{ $purchaseOrder->po_number }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; }
        }
    </style>
</head>
<body class="bg-slate-100 py-8 text-slate-900">
    <div class="mx-auto max-w-4xl px-4">
        <!-- Print Action Bar -->
        <div class="no-print mb-6 flex items-center justify-between rounded-xl bg-slate-900 px-5 py-3.5 text-white shadow">
            <div class="text-sm">
                Dokumen Resmi Purchase Order: <strong class="font-mono text-indigo-400">{{ $purchaseOrder->po_number }}</strong>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('inventory.dashboard') }}" class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs text-slate-300 hover:bg-slate-800">
                    &larr; Kembali ke Dashboard
                </a>
                <button onclick="window.print()" class="rounded-lg bg-indigo-600 px-4 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500">
                    Cetak / Simpan PDF
                </button>
            </div>
        </div>

        <!-- Printable Document Sheet -->
        <div class="rounded-2xl border border-slate-200 bg-white p-10 shadow-sm">
            <div class="flex flex-wrap items-start justify-between border-b-2 border-slate-900 pb-6">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">PURCHASE ORDER (PO)</h1>
                    <p class="mt-1 text-xs text-slate-500">AUTOINVENTORY & REORDER ALERT SYSTEM — WAREHOUSE DIVISION</p>
                </div>
                <div class="text-right">
                    <div class="font-mono text-lg font-bold text-slate-900">{{ $purchaseOrder->po_number }}</div>
                    <div class="mt-1 inline-block rounded border px-2.5 py-0.5 text-xs font-bold uppercase
                        {{ $purchaseOrder->status === 'draft' ? 'border-amber-500 bg-amber-50 text-amber-800' : 'border-emerald-600 bg-emerald-50 text-emerald-800' }}">
                        STATUS: {{ strtoupper($purchaseOrder->status) }}
                    </div>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-2 gap-8 text-sm">
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Kepada Supplier (Vendor):</div>
                    <div class="mt-1 font-bold text-slate-900 text-base">{{ $purchaseOrder->supplier?->name }}</div>
                    <div class="text-slate-600">Kode Vendor: {{ $purchaseOrder->supplier?->code }}</div>
                    <div class="text-slate-600">{{ $purchaseOrder->supplier?->address }}</div>
                    <div class="text-slate-600">Telp: {{ $purchaseOrder->supplier?->phone }} | Email: {{ $purchaseOrder->supplier?->email }}</div>
                </div>
                <div class="text-right">
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Informasi Dokumen:</div>
                    <div class="mt-1 text-slate-700">Tanggal Terbit: <strong>{{ $purchaseOrder->created_at?->format('d F Y H:i') }}</strong></div>
                    <div class="text-slate-700">Otorisasi Supervisor: <strong>{{ $purchaseOrder->approved_at ? $purchaseOrder->approved_at->format('d F Y H:i') : 'Menunggu Verifikasi (DRAFT)' }}</strong></div>
                    <div class="text-slate-700">Estimasi Lead Time: <strong>{{ $purchaseOrder->supplier?->lead_time_days ?? 3 }} Hari Kerja</strong></div>
                </div>
            </div>

            <!-- Line Items Table -->
            <div class="mt-8">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-y-2 border-slate-900 bg-slate-50 text-xs uppercase text-slate-700">
                            <th class="py-3 px-3">No</th>
                            <th class="py-3 px-3">Kode SKU</th>
                            <th class="py-3 px-3">Deskripsi Barang</th>
                            <th class="py-3 px-3 text-right">Kuantitas Reorder</th>
                            <th class="py-3 px-3 text-right">Harga Satuan</th>
                            <th class="py-3 px-3 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($purchaseOrder->items as $idx => $item)
                            <tr>
                                <td class="py-3.5 px-3">{{ $idx + 1 }}</td>
                                <td class="py-3.5 px-3 font-mono font-semibold">{{ $item->product?->sku }}</td>
                                <td class="py-3.5 px-3 font-medium">{{ $item->product?->name }}</td>
                                <td class="py-3.5 px-3 text-right font-mono">{{ number_format($item->quantity) }} {{ $item->product?->unit }}</td>
                                <td class="py-3.5 px-3 text-right font-mono">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                                <td class="py-3.5 px-3 text-right font-mono font-semibold">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-slate-900 bg-slate-50 font-bold">
                            <td colspan="5" class="py-4 px-3 text-right text-base">TOTAL NILAI PURCHASE ORDER</td>
                            <td class="py-4 px-3 text-right font-mono text-base text-slate-900">
                                Rp {{ number_format((float) $purchaseOrder->total_amount, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if ($purchaseOrder->notes)
                <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600">
                    <strong>Catatan Sistem / Alasan Penerbitan Otomatis:</strong><br>
                    {{ $purchaseOrder->notes }}
                </div>
            @endif

            <div class="mt-12 grid grid-cols-2 gap-8 text-center text-xs text-slate-600">
                <div>
                    <p class="font-semibold text-slate-800">Diterbitkan Secara Otonom Oleh:</p>
                    <div class="my-10 font-mono text-slate-400">[GENERATED BY AUTOINVENTORY ENGINE]</div>
                    <p class="border-t border-slate-300 pt-2 font-medium text-slate-800">Sistem AutoInventory & Reorder Alert</p>
                </div>
                <div>
                    <p class="font-semibold text-slate-800">Otorisasi Supervisor / Warehouse Manager:</p>
                    <div class="my-10 font-mono {{ $purchaseOrder->approved_at ? 'text-emerald-700 font-bold' : 'text-amber-600' }}">
                        {{ $purchaseOrder->approved_at ? '[APPROVED: '.$purchaseOrder->approved_at->format('Y-m-d H:i').']' : '[MENUNGGU 1-KLIK OTORISASI]' }}
                    </div>
                    <p class="border-t border-slate-300 pt-2 font-medium text-slate-800">Supervisor Gudang / Purchasing Manager</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
