@extends('layouts.admin')

@section('title', 'Penerimaan Barang Produksi (Inbound)')

@section('content')
<div class="space-y-6" x-data="{ showAddBatch: false }">
    <!-- Header Banner -->
    <div class="rounded-2xl bg-gradient-to-r from-indigo-900 via-slate-900 to-cyan-900 p-6 text-white shadow-lg">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="rounded-full bg-cyan-500/20 px-3 py-0.5 text-xs font-bold text-cyan-300 ring-1 ring-cyan-400/30">Inbound Gudang</span>
                    <span class="rounded-full bg-indigo-500/20 px-3 py-0.5 text-xs font-semibold text-indigo-200">AutoInventory • Staging Area</span>
                </div>
                <h2 class="mt-2 text-xl font-bold">Penerimaan Barang Produksi (Menyimpan Barang Jadi)</h2>
                <p class="mt-1 text-sm text-slate-300">
                    Pendaftaran barang jadi yang baru turun dari area produksi ke <em>Staging Area</em> gudang dengan pemindaian <em>barcode</em> atau pencarian SKU / Batch ID manual.
                </p>
            </div>
            <button type="button" @click="showAddBatch = !showAddBatch"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-xs font-semibold text-white ring-1 ring-white/20 backdrop-blur hover:bg-white/20">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                Tambah Batch Produksi Baru
            </button>
        </div>

        <!-- Form Tambah Batch Produksi -->
        <div x-cloak x-show="showAddBatch" x-transition class="mt-5 rounded-xl border border-white/15 bg-slate-900/80 p-4">
            <form method="POST" action="{{ route('wms.inbound.store-batch') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                @csrf
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-300">Produk Jadi</label>
                    <select name="product_id" required class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-800 px-3 py-2 text-sm text-white">
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}">{{ $product->sku }} — {{ $product->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300">Kuantitas Batch</label>
                    <input type="number" name="quantity" value="50" min="1" max="5000" required class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-800 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300">Lini Produksi Asal</label>
                    <input type="text" name="production_line" value="Lini Perakitan Elektronik SMT-01" required class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-800 px-3 py-2 text-sm text-white">
                </div>
                <div class="sm:col-span-4 flex justify-end gap-2">
                    <button type="button" @click="showAddBatch = false" class="rounded-lg px-3 py-1.5 text-xs text-slate-300 hover:bg-slate-800">Batal</button>
                    <button type="submit" class="rounded-lg bg-cyan-500 px-4 py-1.5 text-xs font-bold text-slate-950 hover:bg-cyan-400">Kirim ke Staging Area (Status: Selesai Packing)</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Scanner Bar -->
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Pemindaian Barcode Palet / Pencarian Manual</h3>
                <p class="text-xs text-slate-500">Pindai <em>barcode</em> label palet/kardus, atau ketikkan nomor <strong>SKU</strong> / <strong>Batch ID</strong> secara manual jika <em>barcode</em> tidak terbaca.</p>
            </div>
            <a href="{{ route('wms.inbound.index', ['scan' => 'BARCODE-TIDAK-TERDAFTAR-999']) }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                Simulasi Barcode Tidak Terdaftar
            </a>
        </div>

        <form method="GET" action="{{ route('wms.inbound.index') }}" class="flex flex-col gap-3 sm:flex-row">
            <div class="relative flex-1">
                <input type="text" name="scan" value="{{ $scannedQuery }}"
                       placeholder="Scan Barcode Palet (contoh: 8997001261101) atau ketik SKU / Batch ID..."
                       class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-2.5 font-mono text-sm text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none">
            </div>
            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>
                Pindai / Cari Batch
            </button>
            @if ($scannedQuery !== '')
                <a href="{{ route('wms.inbound.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">Reset</a>
            @endif
        </form>

        <!-- Peringatan Barang Tidak Terdaftar -->
        @if ($scanError)
            <div class="mt-4 flex items-start gap-3 rounded-xl border-2 border-rose-500 bg-rose-50 p-4 text-rose-900 shadow-sm">
                <svg class="h-6 w-6 shrink-0 text-rose-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-rose-700">Peringatan Sistem • Barang Tidak Terdaftar</div>
                    <div class="mt-0.5 text-sm font-bold">{{ $scanError }}</div>
                    <div class="mt-1 text-xs text-rose-700">Kode yang dipindai/diketik: <code class="font-mono font-bold">{{ $scannedQuery }}</code></div>
                </div>
            </div>
        @endif

        <!-- Hasil Scan Ditemukan -->
        @if ($scannedBatch)
            <div class="mt-4 rounded-xl border-2 border-emerald-500 bg-emerald-50/70 p-4">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-600 px-2.5 py-0.5 text-[11px] font-bold text-white">Barcode Dikenali</span>
                        <h4 class="mt-1.5 text-base font-bold text-slate-900">{{ $scannedBatch->product?->name }}</h4>
                        <div class="mt-1 flex flex-wrap gap-4 text-xs text-slate-600">
                            <span>SKU: <strong class="font-mono text-slate-900">{{ $scannedBatch->product?->sku }}</strong></span>
                            <span>Batch ID: <strong class="font-mono text-slate-900">{{ $scannedBatch->batch_code }}</strong></span>
                            <span>Barcode: <strong class="font-mono text-slate-900">{{ $scannedBatch->barcode }}</strong></span>
                            <span>Kuantitas Masuk: <strong class="text-emerald-700">+{{ $scannedBatch->quantity }} {{ $scannedBatch->product?->unit }}</strong></span>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('wms.inbound.receive', $scannedBatch) }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-md hover:bg-emerald-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                            Terima Barang (Simpan ke Gudang)
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <!-- Daftar Batch Produksi Berstatus "Selesai Packing" -->
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Daftar Batch Produksi di Staging Area (Status: "Selesai Packing")</h3>
                <p class="text-xs text-slate-500">Klik <strong>Scan Barcode</strong> untuk memindai label palet, atau klik <strong>Terima Barang</strong> setelah verifikasi fisik.</p>
            </div>
            <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700">{{ $pendingBatches->count() }} Batch Menunggu</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Batch ID &amp; Barcode</th>
                        <th class="px-4 py-3">Nama Barang Jadi (SKU)</th>
                        <th class="px-4 py-3">Lini Produksi</th>
                        <th class="px-4 py-3 text-right">Kuantitas</th>
                        <th class="px-4 py-3 text-center">Status Produksi</th>
                        <th class="px-4 py-3 text-right">Aksi Staff Warehouse</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($pendingBatches as $batch)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs font-bold text-slate-900">{{ $batch->batch_code }}</div>
                                <div class="font-mono text-[11px] text-slate-500">BC: {{ $batch->barcode }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $batch->product?->name }}</div>
                                <div class="font-mono text-xs text-indigo-600">{{ $batch->product?->sku }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $batch->production_line }}</td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-emerald-700">+{{ number_format($batch->quantity) }} {{ $batch->product?->unit }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Selesai Packing</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('wms.inbound.index', ['scan' => $batch->barcode]) }}"
                                       class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                        Scan Barcode
                                    </a>
                                    <form method="POST" action="{{ route('wms.inbound.receive', $batch) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">
                                            Terima Barang
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">
                                Seluruh batch produksi telah diterima ke sistem gudang.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Riwayat Batch yang Sudah Diterima -->
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Riwayat Batch Barang Jadi yang Telah Diterima Gudang</h3>
                <p class="text-xs text-slate-500">Barang dengan status <em>Staging Area</em> siap dialokasikan ke rak penyimpanan pada menu <strong>Alokasi Lokasi Rak (Putaway)</strong>.</p>
            </div>
            <a href="{{ route('wms.putaway.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Lanjut ke Alokasi Rak (Putaway) &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5">Batch ID</th>
                        <th class="px-4 py-2.5">Produk (SKU)</th>
                        <th class="px-4 py-2.5 text-right">Kuantitas</th>
                        <th class="px-4 py-2.5">Diterima Oleh</th>
                        <th class="px-4 py-2.5">Status Lokasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-xs">
                    @foreach ($receivedBatches as $batch)
                        <tr>
                            <td class="px-4 py-2.5 font-mono font-semibold text-slate-800">{{ $batch->batch_code }}</td>
                            <td class="px-4 py-2.5">
                                <span class="font-semibold text-slate-900">{{ $batch->product?->name }}</span>
                                <span class="ml-1 font-mono text-slate-500">({{ $batch->product?->sku }})</span>
                            </td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold text-emerald-700">+{{ $batch->quantity }} {{ $batch->product?->unit }}</td>
                            <td class="px-4 py-2.5 text-slate-600">{{ $batch->received_by }} • {{ $batch->received_at?->format('d M Y H:i') }}</td>
                            <td class="px-4 py-2.5">
                                @if ($batch->status === 'diterima_gudang')
                                    <span class="rounded-full bg-cyan-100 px-2.5 py-0.5 font-semibold text-cyan-800">Tersedia (Staging Area — Menunggu Putaway)</span>
                                @else
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 font-semibold text-emerald-800">Tersimpan di Rak ({{ $batch->allocatedRack?->code ?? $batch->product?->rack?->code }})</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
