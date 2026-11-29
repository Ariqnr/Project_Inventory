@extends('layouts.admin')

@section('title', 'Purchase Order')

@section('actions')
    @can('export-reports')
        <a href="{{ route('exports.po.csv') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">⬇ Export CSV</a>
    @endcan
@endsection

@section('content')
    <!-- Status tabs -->
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('purchase-orders.index') }}"
           class="rounded-full px-4 py-1.5 text-xs font-semibold {{ $statusFilter === null ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">
            Semua <span class="ml-1 opacity-70">{{ $statusCounts->sum() }}</span>
        </a>
        @foreach ($statuses as $status)
            <a href="{{ route('purchase-orders.index', ['status' => $status]) }}"
               class="rounded-full px-4 py-1.5 text-xs font-semibold capitalize {{ $statusFilter === $status ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                {{ $status }} <span class="ml-1 opacity-70">{{ $statusCounts[$status] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    @cannot('approve-purchase-orders')
        <div class="rounded-xl border border-sky-200 bg-sky-50 p-3.5 text-xs text-sky-800">
            ℹ Anda login sebagai <strong>{{ auth()->user()->role->label() }}</strong>. Otorisasi draf PO hanya dapat dilakukan oleh Supervisor/Manager atau Administrator. Anda tetap dapat <strong>menerima barang</strong> untuk PO berstatus approved/sent.
        </div>
    @endcannot

    <div class="space-y-4">
        @forelse ($purchaseOrders as $po)
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <span class="font-mono text-sm font-bold text-slate-900">{{ $po->po_number }}</span>
                            @include('admin.partials.po-status', ['status' => $po->status])
                        </div>
                        <div class="mt-1 text-sm text-slate-600">{{ $po->supplier?->name }} • <span class="text-slate-400">{{ $po->created_at?->format('d M Y H:i') }}</span></div>
                        @if ($po->notes)
                            <div class="mt-1 max-w-2xl text-xs text-slate-400">{{ $po->notes }}</div>
                        @endif
                    </div>
                    <div class="text-right">
                        <div class="text-xs text-slate-500">Total</div>
                        <div class="font-mono text-lg font-bold text-emerald-600">Rp {{ number_format((float) $po->total_amount, 0, ',', '.') }}</div>
                    </div>
                </div>

                <table class="w-full text-left text-sm">
                    <tbody class="divide-y divide-slate-50">
                        @foreach ($po->items as $item)
                            <tr>
                                <td class="px-5 py-2 font-mono text-xs text-indigo-600">{{ $item->product?->sku }}</td>
                                <td class="px-4 py-2 text-slate-700">{{ $item->product?->name }}</td>
                                <td class="px-4 py-2 text-right font-mono text-xs text-slate-500">{{ number_format($item->quantity) }} {{ $item->product?->unit }} × Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                                <td class="px-5 py-2 text-right font-mono text-sm font-semibold text-slate-800">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-50 px-5 py-3">
                    <a href="{{ route('purchase-orders.document', $po) }}" target="_blank" class="text-xs font-semibold text-indigo-600 hover:text-indigo-500">🖨 Cetak / PDF Dokumen</a>
                    <div class="flex flex-wrap gap-2">
                        @can('approve-purchase-orders')
                            @if ($po->status === 'draft')
                                <form action="{{ route('purchase-orders.approve', $po) }}" method="POST">@csrf
                                    <button class="rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500">✓ 1-Klik Approve</button>
                                </form>
                            @endif
                            @if ($po->status === 'approved')
                                <form action="{{ route('purchase-orders.send', $po) }}" method="POST">@csrf
                                    <button class="rounded-lg bg-indigo-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500">Kirim ke Supplier</button>
                                </form>
                            @endif
                            @if (in_array($po->status, ['draft', 'approved', 'sent'], true))
                                <form action="{{ route('purchase-orders.cancel', $po) }}" method="POST" onsubmit="return confirm('Batalkan PO {{ $po->po_number }}?')">@csrf
                                    <button class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50">Batalkan</button>
                                </form>
                            @endif
                        @endcan
                        @can('receive-purchase-orders')
                            @if (in_array($po->status, ['approved', 'sent'], true))
                                <form action="{{ route('purchase-orders.complete', $po) }}" method="POST" onsubmit="return confirm('Konfirmasi barang PO {{ $po->po_number }} sudah diterima di gudang?')">@csrf
                                    <button class="rounded-lg bg-cyan-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-cyan-500">📦 Terima Barang & Restock</button>
                                </form>
                            @endif
                        @endcan
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-400">Belum ada Purchase Order.</div>
        @endforelse
    </div>

    <div>{{ $purchaseOrders->links() }}</div>
@endsection
