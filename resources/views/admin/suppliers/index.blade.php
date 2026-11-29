@extends('layouts.admin')

@section('title', 'Supplier')

@section('content')
<div x-data="supplierPage()" class="space-y-6">
    <div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">Daftar Supplier</h2>
            <p class="text-xs text-slate-500">Lead time supplier dipakai untuk mendeteksi DIR warning.</p>
        </div>
        <button type="button" @click="openCreate()" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">+ Tambah Supplier</button>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($suppliers as $supplier)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="font-mono text-xs font-semibold text-indigo-600">{{ $supplier->code }}</div>
                        <div class="text-base font-semibold text-slate-900">{{ $supplier->name }}</div>
                    </div>
                    <button type="button" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs text-slate-600 hover:bg-slate-100"
                            data-supplier="{{ json_encode($supplier->only(['id', 'code', 'name', 'email', 'phone', 'address', 'lead_time_days'])) }}"
                            x-on:click="openEdit(JSON.parse($el.dataset.supplier))">Edit</button>
                </div>
                <div class="mt-3 space-y-1 text-xs text-slate-500">
                    <div>✉ {{ $supplier->email ?? '-' }}</div>
                    <div>☎ {{ $supplier->phone ?? '-' }}</div>
                    <div class="line-clamp-2">📍 {{ $supplier->address ?? '-' }}</div>
                </div>
                <div class="mt-4 grid grid-cols-3 gap-2 border-t border-slate-100 pt-3 text-center">
                    <div><div class="text-lg font-bold text-slate-900">{{ $supplier->products_count }}</div><div class="text-[11px] text-slate-500">Produk</div></div>
                    <div><div class="text-lg font-bold text-amber-600">{{ $supplier->open_purchase_orders_count }}</div><div class="text-[11px] text-slate-500">PO Aktif</div></div>
                    <div><div class="text-lg font-bold text-cyan-600">{{ $supplier->lead_time_days }}</div><div class="text-[11px] text-slate-500">Lead Time (hr)</div></div>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-400">Belum ada supplier.</div>
        @endforelse
    </div>

    <div x-cloak x-show="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @keydown.escape.window="modalOpen = false">
        <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl" @click.outside="modalOpen = false">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-semibold" x-text="isEdit ? 'Edit Supplier' : 'Tambah Supplier'"></h3>
                <button type="button" class="text-xl text-slate-400" @click="modalOpen = false">&times;</button>
            </div>
            <form method="POST" :action="isEdit ? '{{ url('suppliers') }}/' + form.id : '{{ route('suppliers.store') }}'" class="space-y-4 px-6 py-5">
                @csrf
                <template x-if="isEdit"><input type="hidden" name="_method" value="PUT"></template>
                <div class="grid grid-cols-3 gap-3">
                    <div><label class="mb-1 block text-xs font-medium text-slate-600">Kode</label><input name="code" x-model="form.code" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                    <div class="col-span-2"><label class="mb-1 block text-xs font-medium text-slate-600">Nama</label><input name="name" x-model="form.name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="mb-1 block text-xs font-medium text-slate-600">Email</label><input type="email" name="email" x-model="form.email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                    <div><label class="mb-1 block text-xs font-medium text-slate-600">Telepon</label><input name="phone" x-model="form.phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                </div>
                <div><label class="mb-1 block text-xs font-medium text-slate-600">Alamat</label><textarea name="address" x-model="form.address" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea></div>
                <div><label class="mb-1 block text-xs font-medium text-slate-600">Lead Time (hari)</label><input type="number" min="0" name="lead_time_days" x-model="form.lead_time_days" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalOpen = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-600">Batal</button>
                    <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function supplierPage() {
        const blank = { id: null, code: '', name: '', email: '', phone: '', address: '', lead_time_days: 3 };
        return {
            modalOpen: false, isEdit: false, form: { ...blank },
            openCreate() { this.isEdit = false; this.form = { ...blank }; this.modalOpen = true; },
            openEdit(supplier) { this.isEdit = true; this.form = { ...blank, ...supplier }; this.modalOpen = true; },
        };
    }
</script>
@endpush
