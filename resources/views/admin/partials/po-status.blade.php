@php
    $poStatusClasses = [
        'draft' => 'bg-amber-100 text-amber-700 ring-amber-600/20',
        'approved' => 'bg-sky-100 text-sky-700 ring-sky-600/20',
        'sent' => 'bg-indigo-100 text-indigo-700 ring-indigo-600/20',
        'completed' => 'bg-emerald-100 text-emerald-700 ring-emerald-600/20',
        'cancelled' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
    ];
@endphp
<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold uppercase ring-1 ring-inset {{ $poStatusClasses[$status] ?? '' }}">{{ $status }}</span>
