@extends('layouts.admin')

@section('title', 'Mutasi Stok')

@section('content')
<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <!-- Entry form -->
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-1">
        <h2 class="text-sm font-semibold text-slate-900">Input Transaksi Gudang</h2>
        <p class="mb-4 text-xs text-slate-500">Diproses atomik dengan <code class="font-mono">lockForUpdate()</code>. Stok ≤ safety stock otomatis memicu draf PO.</p>

        <form action="{{ route('inventory.movements.store') }}" method="POST" class="space-y-4" x-data="{ type: '{{ old('type', 'out') }}' }">
            @csrf
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Produk</label>
                <select name="product_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected((int) old('product_id') === $product->id)>
                            [{{ $product->sku }}] {{ $product->name }} — stok {{ $product->current_stock }} {{ $product->unit }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Tipe Mutasi</label>
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border px-3 py-2.5 text-sm font-semibold transition"
                           :class="type === 'out' ? 'border-rose-400 bg-rose-50 text-rose-700' : 'border-slate-200 text-slate-500'">
                        <input type="radio" name="type" value="out" x-model="type" class="sr-only"> ↑ OUT (Keluar)
                    </label>
                    <label class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border px-3 py-2.5 text-sm font-semibold transition"
                           :class="type === 'in' ? 'border-emerald-400 bg-emerald-50 text-emerald-700' : 'border-slate-200 text-slate-500'">
                        <input type="radio" name="type" value="in" x-model="type" class="sr-only"> ↓ IN (Masuk)
                    </label>
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Kuantitas</label>
                <input type="number" name="quantity" min="1" value="{{ old('quantity', 1) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Catatan Referensi</label>
                <input type="text" name="reference_note" value="{{ old('reference_note') }}" placeholder="mis. SO-2026-089 / WO-PROD-12" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <button class="w-full rounded-lg bg-indigo-600 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Proses Transaksi</button>
        </form>
    </div>

    <!-- History -->
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Riwayat Mutasi</h2>
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <select name="product_id" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                    <option value="">Semua produk</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected($productFilter === $product->id)>{{ $product->sku }}</option>
                    @endforeach
                </select>
                <select name="type" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                    <option value="">IN & OUT</option>
                    <option value="in" @selected($typeFilter === 'in')>IN</option>
                    <option value="out" @selected($typeFilter === 'out')>OUT</option>
                </select>
                <button class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-medium text-white">Filter</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-4 py-3">Tipe</th>
                        <th class="px-4 py-3">Produk</th>
                        <th class="px-4 py-3">Referensi</th>
                        <th class="px-5 py-3 text-right">Qty</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($movements as $movement)
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500">{{ $movement->created_at?->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3">@include('admin.partials.movement-type', ['type' => $movement->type])</td>
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs text-indigo-600">{{ $movement->product?->sku }}</div>
                                <div class="text-slate-800">{{ $movement->product?->name }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $movement->reference_note ?? '-' }}</td>
                            <td class="px-5 py-3 text-right font-mono font-bold {{ $movement->type === 'in' ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $movement->type === 'in' ? '+' : '−' }}{{ number_format($movement->quantity) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada mutasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $movements->links() }}</div>
    </div>
</div>
@endsection
