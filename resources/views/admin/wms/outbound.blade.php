@extends('layouts.admin')

@section('title', 'Pengeluaran Barang (Outbound / Picking)')

@section('content')
<div class="space-y-6" x-data="{ showCreateDo: false }">
    <!-- Header Banner -->
    <div class="rounded-2xl bg-gradient-to-r from-slate-900 via-teal-950 to-slate-900 p-6 text-white shadow-lg">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="rounded-full bg-teal-400/20 px-3 py-0.5 text-xs font-bold text-teal-300 ring-1 ring-teal-400/30">Outbound &amp; Picking</span>
                    <span class="rounded-full bg-indigo-500/20 px-3 py-0.5 text-xs font-semibold text-indigo-200">AutoInventory • Surat Jalan / DO</span>
                </div>
                <h2 class="mt-2 text-xl font-bold">Pengeluaran Barang / Picking List</h2>
                <p class="mt-1 text-sm text-slate-300">
                    Instruksi pengambilan barang (<em>Picking List</em>) dari dokumen Surat Jalan/DO lengkap dengan petunjuk koordinat rak, validasi pindai SKU, dan pelaporan selisih stok fisik.
                </p>
            </div>
            <button type="button" @click="showCreateDo = !showCreateDo"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-xs font-semibold text-white ring-1 ring-white/20 hover:bg-white/20">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                Terbitkan Surat Jalan / Picking List Baru
            </button>
        </div>

        <!-- Form Terbitkan Surat Jalan -->
        <div x-cloak x-show="showCreateDo" x-transition class="mt-5 rounded-xl border border-white/15 bg-slate-900/80 p-4">
            <form method="POST" action="{{ route('wms.outbound.store') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-300">Instansi / Proyek Tujuan Pengiriman</label>
                    <input type="text" name="customer_name" value="Distribusi Proyek Regional Jawa Barat" required class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-800 px-3 py-2 text-sm text-white">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-300">Produk Jadi (Beserta Koordinat Rak)</label>
                    <select name="product_id" required class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-800 px-3 py-2 text-sm text-white">
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}">
                                {{ $product->sku }} — {{ $product->name }} (Rak: {{ $product->rack?->code ?? 'Staging' }} | Stok: {{ $product->current_stock }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300">Kuantitas Kirim</label>
                    <input type="number" name="requested_qty" value="10" min="1" max="2000" required class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-800 px-3 py-2 text-sm text-white">
                </div>
                <div class="sm:col-span-4 flex justify-end gap-2">
                    <button type="button" @click="showCreateDo = false" class="rounded-lg px-3 py-1.5 text-xs text-slate-300 hover:bg-slate-800">Batal</button>
                    <button type="submit" class="rounded-lg bg-teal-400 px-4 py-1.5 text-xs font-bold text-slate-950 hover:bg-teal-300">Terbitkan Tugas Picking List</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Daftar Tugas Picking List Aktif -->
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Daftar Tugas Picking List Hari Ini (Status: Menunggu Pengambilan)</h3>
                <p class="text-xs text-slate-500">Menampilkan nomor dokumen Surat Jalan/DO, rincian barang, dan petunjuk lokasi rak penyimpanan.</p>
            </div>
            <span class="rounded-full bg-teal-100 px-3 py-1 text-xs font-bold text-teal-800">{{ $activePickingLists->count() }} Dokumen Aktif</span>
        </div>

        <div class="divide-y divide-slate-200">
            @forelse ($activePickingLists as $picking)
                <div class="p-5" x-data="{
                    scannedSku: '{{ $picking->product?->sku }}',
                    pickedQty: {{ $picking->requested_qty }},
                    showDiscrepancy: false
                }">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-md bg-indigo-50 px-2.5 py-0.5 font-mono text-xs font-bold text-indigo-700">{{ $picking->document_number }}</span>
                                <span class="text-xs font-semibold text-slate-700">&rarr; {{ $picking->customer_name }}</span>
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 font-mono text-xs font-bold text-emerald-800">
                                    Lokasi Rak: {{ $picking->product?->rack?->code ?? 'STAGING-01' }} ({{ $picking->product?->rack?->aisle ?? 'Area Transit' }} • Tingkat {{ $picking->product?->rack?->level ?? 1 }})
                                </span>
                            </div>
                            <h4 class="mt-1.5 text-base font-bold text-slate-900">{{ $picking->product?->name }}</h4>
                            <div class="mt-1 flex flex-wrap gap-4 text-xs text-slate-600">
                                <span>Target SKU Wajib Pindai: <strong class="font-mono text-indigo-700">{{ $picking->product?->sku }}</strong></span>
                                <span>Kuantitas Permintaan DO: <strong class="font-mono text-slate-900">{{ $picking->requested_qty }} {{ $picking->product?->unit }}</strong></span>
                                <span>Stok Tersedia di Sistem: <strong class="font-mono text-slate-900">{{ $picking->product?->current_stock }} {{ $picking->product?->unit }}</strong></span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button"
                                    @click="scannedSku = 'SKU-SALAH-PINDAI-999'"
                                    class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                Simulasi Salah Pindai SKU
                            </button>
                            <button type="button"
                                    @click="showDiscrepancy = !showDiscrepancy"
                                    class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100">
                                Lapor Selisih Stok
                            </button>
                        </div>
                    </div>

                    <!-- Form Pengambilan Barang -->
                    <form method="POST" action="{{ route('wms.outbound.process', $picking) }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-600">1. Scan Barcode / Nomor SKU Barang Diambil</label>
                            <input type="text" name="scanned_sku" x-model="scannedSku" required
                                   class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs text-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600">2. Kuantitas Barang Ditarik dari Rak</label>
                            <input type="number" name="picked_qty" x-model="pickedQty" min="1" required
                                   class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs text-slate-900">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="w-full rounded-lg bg-teal-600 px-4 py-2 text-xs font-bold text-white shadow hover:bg-teal-700">
                                Selesaikan Pengambilan (Potong Stok)
                            </button>
                        </div>
                    </form>

                    <!-- Form Lapor Selisih Stok -->
                    <div x-cloak x-show="showDiscrepancy" x-transition class="mt-4 rounded-xl border border-amber-300 bg-amber-50 p-4">
                        <form method="POST" action="{{ route('wms.outbound.discrepancy', $picking) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                            @csrf
                            <div class="flex-1">
                                <label class="block text-xs font-bold text-amber-900">Catatan Selisih Stok Fisik di Rak (Kirim Notifikasi Investigasi ke Supervisor)</label>
                                <input type="text" name="discrepancy_note"
                                       value="Stok fisik di {{ $picking->product?->rack?->code ?? 'Rak' }} kurang 2 {{ $picking->product?->unit }} dari catatan sistem (kemungkinan rusak/belum tercatat)"
                                       required class="mt-1 w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-xs text-slate-900">
                            </div>
                            <button type="submit" class="rounded-lg bg-amber-600 px-4 py-2 text-xs font-bold text-white hover:bg-amber-700">
                                Tunda Pengiriman &amp; Kirim Investigasi ke Supervisor
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">
                    Seluruh dokumen <em>Picking List</em> hari ini telah selesai diproses.
                </div>
            @endforelse
        </div>
    </div>

    <!-- Daftar Dokumen Tertunda Akibat Selisih Stok -->
    @if ($discrepancyLists->count() > 0)
        <div class="rounded-xl border border-amber-300 bg-amber-50/60 p-5 shadow-sm">
            <h3 class="text-sm font-bold text-amber-900">Pengiriman Tertunda — Menunggu Investigasi Selisih Stok Supervisor</h3>
            <div class="mt-3 space-y-2">
                @foreach ($discrepancyLists as $disc)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-amber-200 bg-white px-4 py-2.5 text-xs">
                        <div>
                            <span class="font-mono font-bold text-slate-900">{{ $disc->document_number }}</span>
                            <span class="mx-1 text-slate-400">•</span>
                            <span class="font-semibold text-slate-800">{{ $disc->product?->name }} ({{ $disc->product?->sku }})</span>
                            <span class="mx-1 text-slate-400">•</span>
                            <span class="text-rose-700">{{ $disc->discrepancy_note }}</span>
                        </div>
                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 font-semibold text-amber-800">Dilaporkan oleh {{ $disc->picked_by }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Riwayat Picking List Selesai / Siap Kirim -->
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h3 class="text-sm font-bold text-slate-900">Riwayat Dokumen Picking List Berstatus "Selesai / Siap Kirim"</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5">No. Dokumen (SJ/DO)</th>
                        <th class="px-4 py-2.5">Instansi Tujuan</th>
                        <th class="px-4 py-2.5">Produk Jadi (SKU)</th>
                        <th class="px-4 py-2.5 text-right">Qty Diambil</th>
                        <th class="px-4 py-2.5">Petugas Picking</th>
                        <th class="px-4 py-2.5">Status Dokumen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-xs">
                    @foreach ($completedLists as $done)
                        <tr>
                            <td class="px-4 py-2.5 font-mono font-bold text-slate-900">{{ $done->document_number }}</td>
                            <td class="px-4 py-2.5 text-slate-700">{{ $done->customer_name }}</td>
                            <td class="px-4 py-2.5">
                                <span class="font-semibold text-slate-900">{{ $done->product?->name }}</span>
                                <span class="font-mono text-slate-500">({{ $done->product?->sku }})</span>
                            </td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold text-rose-600">-{{ $done->picked_qty }} {{ $done->product?->unit }}</td>
                            <td class="px-4 py-2.5 text-slate-600">{{ $done->picked_by }} • {{ $done->completed_at?->format('d M Y H:i') }}</td>
                            <td class="px-4 py-2.5">
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 font-semibold text-emerald-800">Selesai / Siap Kirim</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
