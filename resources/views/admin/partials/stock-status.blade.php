@php
    $map = [
        'out_of_stock' => ['HABIS', 'bg-rose-100 text-rose-700 ring-rose-600/20'],
        'critical' => ['KRITIS', 'bg-rose-100 text-rose-700 ring-rose-600/20'],
        'warning' => ['WARNING', 'bg-amber-100 text-amber-700 ring-amber-600/20'],
        'healthy' => ['AMAN', 'bg-emerald-100 text-emerald-700 ring-emerald-600/20'],
    ];
    [$statusLabel, $statusClasses] = $map[$status] ?? ['-', 'bg-slate-100 text-slate-600 ring-slate-500/20'];
@endphp
<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $statusClasses }}">{{ $statusLabel }}</span>
