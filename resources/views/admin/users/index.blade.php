@extends('layouts.admin')

@section('title', 'Pengguna & Role')

@php
    $abilityLabels = [
        'view-dashboard' => 'Lihat dashboard, produk & analitik',
        'record-stock-movements' => 'Input mutasi stok IN / OUT',
        'receive-purchase-orders' => 'Terima barang dari PO (restock)',
        'view-purchase-orders' => 'Lihat & cetak dokumen PO',
        'approve-purchase-orders' => 'Otorisasi / kirim / batalkan PO',
        'manage-products' => 'Kelola master produk & safety stock',
        'manage-suppliers' => 'Kelola master supplier',
        'run-inventory-scan' => 'Jalankan scan burn rate & simulasi',
        'export-reports' => 'Export laporan CSV / PDF',
        'manage-users' => 'Kelola pengguna & role',
    ];
@endphp

@section('content')
<div x-data="userPage()" class="space-y-6">
    <!-- Role summary cards -->
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        @foreach ($roles as $role)
            <a href="{{ route('users.index', ['role' => $role->value]) }}"
               class="rounded-2xl border bg-white p-5 shadow-sm transition hover:shadow-md {{ $roleFilter === $role ? 'border-indigo-400 ring-2 ring-indigo-100' : 'border-slate-200' }}">
                <div class="flex items-center justify-between">
                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $role->badgeClasses() }}">{{ $role->label() }}</span>
                    <span class="text-2xl font-bold text-slate-900">{{ $roleCounts[$role->value] ?? 0 }}</span>
                </div>
                <p class="mt-3 text-xs text-slate-500">{{ $role->description() }}</p>
            </a>
        @endforeach
    </div>

    <!-- Users table -->
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama / email..." class="w-60 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <select name="role" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua role</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected($roleFilter === $role)>{{ $role->label() }}</option>
                    @endforeach
                </select>
                <button class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white">Filter</button>
                @if ($search !== '' || $roleFilter)
                    <a href="{{ route('users.index') }}" class="text-xs text-slate-500 hover:text-slate-700">Reset</a>
                @endif
            </form>
            <button type="button" @click="openCreate()" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">+ Tambah Pengguna</button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Pengguna</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Login Terakhir</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-200 text-xs font-bold text-slate-700">{{ $user->initials() }}</span>
                                    <div>
                                        <div class="font-medium text-slate-800">
                                            {{ $user->name }}
                                            @if (auth()->user()->is($user))<span class="ml-1 text-[10px] font-semibold text-indigo-600">(Anda)</span>@endif
                                        </div>
                                        <div class="text-xs text-slate-500">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3"><span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $user->role->badgeClasses() }}">{{ $user->role->label() }}</span></td>
                            <td class="px-4 py-3">
                                @if ($user->is_active)
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Aktif</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500"><span class="h-2 w-2 rounded-full bg-slate-400"></span>Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $user->last_login_at?->diffForHumans() ?? 'Belum pernah' }}</td>
                            <td class="px-5 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    <button type="button" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-100"
                                            data-user="{{ json_encode(['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role->value, 'is_active' => $user->is_active]) }}"
                                            x-on:click="openEdit(JSON.parse($el.dataset.user))">Edit</button>
                                    @unless (auth()->user()->is($user))
                                        <form action="{{ route('users.destroy', $user) }}" method="POST" onsubmit="return confirm('Hapus pengguna {{ $user->name }}?')">
                                            @csrf @method('DELETE')
                                            <button class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50">Hapus</button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">Tidak ada pengguna.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $users->links() }}</div>
    </div>

    <!-- Permission matrix -->
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h3 class="text-sm font-semibold text-slate-900">Matriks Hak Akses per Role</h3>
            <p class="text-xs text-slate-500">Didefinisikan sebagai Laravel Gate di <code class="font-mono">AppServiceProvider::PERMISSIONS</code>.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Hak Akses</th>
                        @foreach ($roles as $role)
                            <th class="px-4 py-3 text-center">{{ $role->label() }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($permissionMatrix as $ability => $allowedRoles)
                        <tr>
                            <td class="px-5 py-2.5">
                                <div class="text-slate-700">{{ $abilityLabels[$ability] ?? $ability }}</div>
                                <div class="font-mono text-[11px] text-slate-400">{{ $ability }}</div>
                            </td>
                            @foreach ($roles as $role)
                                <td class="px-4 py-2.5 text-center">
                                    @if (in_array($role, $allowedRoles, true))
                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">✓</span>
                                    @else
                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-slate-100 text-slate-400">—</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal -->
    <div x-cloak x-show="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @keydown.escape.window="modalOpen = false">
        <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl" @click.outside="modalOpen = false">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-semibold" x-text="isEdit ? 'Edit Pengguna' : 'Tambah Pengguna'"></h3>
                <button type="button" class="text-xl text-slate-400" @click="modalOpen = false">&times;</button>
            </div>
            <form method="POST" :action="isEdit ? '{{ url('users') }}/' + form.id : '{{ route('users.store') }}'" class="space-y-4 px-6 py-5">
                @csrf
                <template x-if="isEdit"><input type="hidden" name="_method" value="PUT"></template>
                <div><label class="mb-1 block text-xs font-medium text-slate-600">Nama Lengkap</label><input name="name" x-model="form.name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                <div><label class="mb-1 block text-xs font-medium text-slate-600">Email</label><input type="email" name="email" x-model="form.email" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Password <span x-show="isEdit" class="text-slate-400">(kosongkan jika tidak diubah)</span></label>
                    <input type="password" name="password" :required="!isEdit" minlength="8" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Role</label>
                    <div class="space-y-2">
                        @foreach ($roles as $role)
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition" :class="form.role === '{{ $role->value }}' ? 'border-indigo-400 bg-indigo-50' : 'border-slate-200'">
                                <input type="radio" name="role" value="{{ $role->value }}" x-model="form.role" class="mt-0.5 text-indigo-600">
                                <span>
                                    <span class="block text-sm font-semibold text-slate-800">{{ $role->label() }}</span>
                                    <span class="block text-xs text-slate-500">{{ $role->description() }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <label x-show="isEdit" class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-indigo-600">
                    Akun aktif
                </label>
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
    function userPage() {
        const blank = { id: null, name: '', email: '', role: 'warehouse_staff', is_active: true };
        return {
            modalOpen: false, isEdit: false, form: { ...blank },
            openCreate() { this.isEdit = false; this.form = { ...blank }; this.modalOpen = true; },
            openEdit(user) { this.isEdit = true; this.form = { ...blank, ...user }; this.modalOpen = true; },
        };
    }
</script>
@endpush
