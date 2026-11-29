@extends('layouts.admin')

@section('title', 'Alokasi Lokasi Rak (Putaway)')

@section('content')
<div class="space-y-6">
    <!-- Header Banner -->
    <div class="rounded-2xl bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 p-6 text-white shadow-lg">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="rounded-full bg-amber-400/20 px-3 py-0.5 text-xs font-bold text-amber-300 ring-1 ring-amber-400/30">Putaway Gudang</span>
                    <span class="rounded-full bg-indigo-500/20 px-3 py-0.5 text-xs font-semibold text-indigo-200">AutoInventory • Pemetaan Rak/Bin</span>
                </div>
                <h2 class="mt-2 text-xl font-bold">Alokasi Lokasi Penyimpanan Rak / Bin (Putaway)</h2>
                <p class="mt-1 text-sm text-slate-300">
                    Merekam titik koordinat lokasi spesifik (<strong>Lorong, Rak, Tingkat</strong>) tempat fisik barang diletakkan oleh <em>Staff Warehouse</em> beserta rekomendasi rak kosong terdekat dan validasi kapasitas rak.
                </p>
            </div>
        </div>
    </div>

    <!-- Peta Kapasitas Rak Gudang -->
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-slate-900">Peta Koordinat &amp; Kapasitas Rak Penyimpanan Gudang</h3>
                <p class="text-xs text-slate-500">Menampilkan nomor rak, lorong, tingkat, serta kapasitas terisi terhadap kapasitas maksimal setiap rak.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($racks as $rack)
                @php
                    $percent = $rack->utilizationPercent();
                    $isFull = $rack->remainingCapacity() === 0;
                @endphp
                <div class="rounded-xl border p-3.5 {{ $isFull ? 'border-rose-300 bg-rose-50/60' : 'border-slate-200 bg-slate-50/60' }}">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-sm font-bold text-slate-900">{{ $rack->code }}</span>
                        @if ($isFull)
                            <span class="rounded-full bg-rose-600 px-2 py-0.5 text-[10px] font-bold text-white">PENUH (100%)</span>
                        @else
                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">Sisa {{ $rack->remainingCapacity() }} unit</span>
                        @endif
                    </div>
                    <div class="mt-1 text-xs font-medium text-slate-600">{{ $rack->aisle }} • Tingkat {{ $rack->level }}</div>
                    <div class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-slate-200">
                        <div class="h-full {{ $isFull ? 'bg-rose-600' : ($percent > 75 ? 'bg-amber-500' : 'bg-indigo-600') }}" style="width: {{ $percent }}%"></div>
                    </div>
                    <div class="mt-1.5 flex justify-between font-mono text-[11px] text-slate-500">
                        <span>Terisi: {{ $rack->used_capacity }}/{{ $rack->max_capacity }}</span>
                        <span>{{ $percent }}%</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Antrean Barang di Staging Area -->
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Antrean Alokasi Lokasi Rak / Putaway (Lokasi Saat Ini: <em>Staging Area</em>)</h3>
                <p class="text-xs text-slate-500">Pindai barcode barang dan pilih/pindai barcode rak tujuan, lalu klik <strong>Konfirmasi Lokasi</strong>.</p>
            </div>
            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800">{{ $putawayQueue->count() }} Antrean Putaway</span>
        </div>

        <div class="divide-y divide-slate-200">
            @forelse ($putawayQueue as $batch)
                @php
                    /** @var \App\Models\Rack|null $recommended */
                    $recommended = $recommendations[$batch->id] ?? null;
                    $fullRack = $racks->first(fn (\App\Models\Rack $r) => $r->remainingCapacity() === 0);
                @endphp
                <div class="p-5" x-data="{
                    scannedProduct: '{{ $batch->barcode }}',
                    selectedRack: '{{ $recommended?->code ?? '' }}'
                }">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-slate-800">{{ $batch->batch_code }}</span>
                                <span class="font-mono text-xs text-indigo-600">{{ $batch->product?->sku }}</span>
                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">Staging Area (Area Transit)</span>
                            </div>
                            <h4 class="mt-1 text-base font-bold text-slate-900">{{ $batch->product?->name }}</h4>
                            <p class="text-xs text-slate-500">
                                Kuantitas Palet: <strong class="text-slate-800">{{ $batch->quantity }} {{ $batch->product?->unit }}</strong> • Barcode Palet: <code class="font-mono font-bold">{{ $batch->barcode }}</code>
                            </p>

                            @if ($recommended)
                                <div class="mt-2 inline-flex items-center gap-2 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs text-indigo-900">
                                    <span class="font-bold text-indigo-700">Rekomendasi Rak Pintar:</span>
                                    <span>Rak Kosong Terdekat &rarr; <strong class="font-mono">{{ $recommended->code }}</strong> ({{ $recommended->aisle }}, Sisa Kapasitas {{ $recommended->remainingCapacity() }} unit)</span>
                                </div>
                            @endif
                        </div>

                        @if ($fullRack)
                            <button type="button"
                                    @click="selectedRack = '{{ $fullRack->code }}'"
                                    class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                Simulasi Pilih Rak Penuh ({{ $fullRack->code }})
                            </button>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('wms.putaway.allocate', $batch) }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-600">1. Scan Barcode Barang / SKU</label>
                            <input type="text" name="scanned_product_code" x-model="scannedProduct" required
                                   class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs text-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600">2. Scan Barcode Rak / Bin Tujuan</label>
                            <select name="rack_code" x-model="selectedRack" required
                                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs text-slate-900">
                                @foreach ($racks as $rack)
                                    <option value="{{ $rack->code }}">
                                        {{ $rack->code }} — {{ $rack->aisle }} (Terisi {{ $rack->used_capacity }}/{{ $rack->max_capacity }}) {{ $rack->remainingCapacity() === 0 ? '[PENUH]' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white shadow hover:bg-indigo-700">
                                Konfirmasi Lokasi (Simpan Koordinat Rak)
                            </button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">
                    Tidak ada barang yang menunggu di <em>Staging Area</em>. Terima batch baru melalui menu <a href="{{ route('wms.inbound.index') }}" class="font-semibold text-indigo-600 underline">Penerimaan Produksi</a>.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
