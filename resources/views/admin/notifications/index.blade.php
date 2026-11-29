@extends('layouts.admin')

@section('title', 'Notifikasi')

@section('actions')
    <form action="{{ route('notifications.read-all') }}" method="POST">
        @csrf
        <button class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">✓ Tandai semua dibaca</button>
    </form>
@endsection

@section('content')
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="divide-y divide-slate-100">
            @forelse ($notifications as $notification)
                @php $data = $notification->data; @endphp
                <div class="flex gap-4 px-5 py-4 {{ $notification->read_at === null ? 'bg-indigo-50/40' : '' }}">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-mono text-xs font-semibold text-rose-600">{{ $data['sku'] ?? 'ALERT' }}</span>
                            <span class="text-xs text-slate-400">{{ $notification->created_at?->diffForHumans() }}</span>
                        </div>
                        <p class="mt-1 text-sm text-slate-700">{{ $data['message'] ?? 'Peringatan stok minimum.' }}</p>
                        <div class="mt-2 flex flex-wrap gap-2 text-[11px]">
                            @if (!empty($data['po_number']))
                                <a href="{{ route('purchase-orders.index', ['status' => 'draft']) }}" class="rounded bg-amber-100 px-2 py-0.5 font-mono font-semibold text-amber-700">PO {{ $data['po_number'] }}</a>
                            @endif
                            @if (isset($data['daily_burn_rate']))
                                <span class="rounded bg-slate-100 px-2 py-0.5 text-slate-600">Burn rate {{ $data['daily_burn_rate'] }}/hr</span>
                            @endif
                            @if (isset($data['days_inventory_remaining']))
                                <span class="rounded bg-slate-100 px-2 py-0.5 text-slate-600">DIR {{ $data['days_inventory_remaining'] }} hr</span>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-10 text-center text-sm text-slate-400">Tidak ada notifikasi.</div>
            @endforelse
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $notifications->links() }}</div>
    </div>
@endsection
