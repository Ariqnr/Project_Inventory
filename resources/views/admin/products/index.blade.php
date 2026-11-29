@extends('layouts.admin')

@section('title', 'Produk & Stok')

@section('content')
<div x-data="productPage()" class="space-y-6">
    <!-- Toolbar -->
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari SKU / nama produk..."
                   class="w-64 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua status</option>
                @foreach (['critical' => 'Kritis', 'out_of_stock' => 'Habis', 'warning' => 'Warning', 'healthy' => 'Aman'] as $value => $label)
                    <option value="{{ $value }}" @selected($statusFilter === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="days" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ([7, 14, 30] as $daysOption)
                    <option value="{{ $daysOption }}" @selected($windowDays === $daysOption)>Burn rate {{ $daysOption }} hari</option>
                @endforeach
            </select>
            <button class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Filter</button>
        </form>

        @can('manage-products')
            <button type="button" @click="openCreate()" class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                + Tambah Produk
            </button>
        @endcan
    </div>

    <!-- Table -->
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">SKU & Produk</th>
                        <th class="px-4 py-3">Supplier</th>
                        <th class="px-4 py-3 text-right">Stok</th>
                        <th class="px-4 py-3 text-right">Safety / Reorder</th>
                        <th class="px-4 py-3 text-right">Burn Rate (7H / {{ $windowDays }}H)</th>
                        <th class="px-4 py-3 text-right">DIR</th>
                        <th class="px-4 py-3">Prediksi Habis</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        @can('manage-products')<th class="px-5 py-3 text-right">Aksi</th>@endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($products as $product)
                        <tr class="hover:bg-slate-50 {{ $product->isBelowSafetyStock() ? 'bg-rose-50/40' : '' }}">
                            <td class="px-5 py-3">
                                <div class="font-mono text-xs font-semibold text-indigo-600">{{ $product->sku }}</div>
                                <div class="font-medium text-slate-800">{{ $product->name }}</div>
                                <div class="text-xs text-slate-500">Rp {{ number_format((float) $product->unit_price, 0, ',', '.') }} / {{ $product->unit }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-slate-700">{{ $product->supplier?->name }}</div>
                                <div class="text-xs text-slate-400">Lead time {{ $product->supplier?->lead_time_days ?? 3 }} hari</div>
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-base font-bold {{ $product->isBelowSafetyStock() ? 'text-rose-600' : 'text-slate-800' }}">
                                {{ number_format($product->current_stock) }} <span class="text-xs font-normal text-slate-400">{{ $product->unit }}</span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-slate-600">{{ $product->min_safety_stock }} / +{{ $product->reorder_quantity }}</td>
                            <td class="px-4 py-3 text-right font-mono">
                                <span class="text-slate-500">{{ number_format((float) $product->burn_rate_7d, 2) }}</span> /
                                <span class="font-semibold text-cyan-600">{{ number_format((float) $product->daily_burn_rate, 2) }}</span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-semibold">
                                {{ $product->days_inventory_remaining !== null ? number_format((float) $product->days_inventory_remaining, 1).' hr' : '∞' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                {{ $product->predicted_stockout_date?->format('d M Y') ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-center">@include('admin.partials.stock-status', ['status' => $product->stock_status])</td>
                            @can('manage-products')
                                <td class="px-5 py-3 text-right">
                                    <button type="button" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-100"
                                            data-product="{{ json_encode($product->only(['id', 'sku', 'name', 'unit', 'unit_price', 'min_safety_stock', 'reorder_quantity', 'supplier_id'])) }}"
                                            x-on:click="openEdit(JSON.parse($el.dataset.product))">
                                        Edit
                                    </button>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-5 py-10 text-center text-slate-400">Tidak ada produk yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @can('manage-products')
        <!-- Modal create / edit -->
        <div x-cloak x-show="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @keydown.escape.window="modalOpen = false">
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl" @click.outside="modalOpen = false">
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h3 class="text-base font-semibold text-slate-900" x-text="isEdit ? 'Edit Produk' : 'Tambah Produk Baru'"></h3>
                    <button type="button" class="text-xl text-slate-400 hover:text-slate-600" @click="modalOpen = false">&times;</button>
                </div>
                <form method="POST" :action="isEdit ? '{{ url('products') }}/' + form.id : '{{ route('inventory.products.store') }}'" class="space-y-4 px-6 py-5">
                    @csrf
                    <template x-if="isEdit"><input type="hidden" name="_method" value="PUT"></template>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">SKU</label>
                            <input name="sku" x-model="form.sku" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Satuan</label>
                            <input name="unit" x-model="form.unit" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Nama Produk</label>
                        <input name="name" x-model="form.name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Harga Satuan (Rp)</label>
                            <input type="number" min="0" name="unit_price" x-model="form.unit_price" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div x-show="!isEdit">
                            <label class="mb-1 block text-xs font-medium text-slate-600">Stok Awal</label>
                            <input type="number" min="0" name="current_stock" x-model="form.current_stock" :disabled="isEdit" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Min Safety Stock</label>
                            <input type="number" min="0" name="min_safety_stock" x-model="form.min_safety_stock" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Reorder Qty</label>
                            <input type="number" min="1" name="reorder_quantity" x-model="form.reorder_quantity" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Supplier</label>
                        <select name="supplier_id" x-model="form.supplier_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p x-show="isEdit" class="rounded-lg bg-slate-50 p-2.5 text-xs text-slate-500">Jumlah stok hanya dapat diubah melalui menu <strong>Mutasi Stok</strong> agar tercatat di audit trail.</p>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalOpen = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">Batal</button>
                        <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
</div>
@endsection

@push('scripts')
<script>
    function productPage() {
        const blank = { id: null, sku: '', name: '', unit: 'pcs', unit_price: 0, current_stock: 0, min_safety_stock: 10, reorder_quantity: 50, supplier_id: '{{ $suppliers->first()?->id }}' };
        return {
            modalOpen: false,
            isEdit: false,
            form: { ...blank },
            openCreate() { this.isEdit = false; this.form = { ...blank }; this.modalOpen = true; },
            openEdit(product) { this.isEdit = true; this.form = { ...blank, ...product, supplier_id: String(product.supplier_id) }; this.modalOpen = true; },
        };
    }
</script>
@endpush
