@extends('layouts.admin')

@section('title', 'Laporan & Export')

@section('content')
    <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
        @php
            $reports = [
                ['title' => 'Laporan Stok & Burn Rate (CSV)', 'desc' => 'Stok, safety stock, burn rate 7/30 hari, DIR, prediksi habis. Kompatibel Microsoft Excel.', 'route' => route('exports.stock.csv', ['days' => 30]), 'cta' => 'Unduh CSV', 'color' => 'emerald', 'target' => null],
                ['title' => 'Laporan Stok (Cetak / PDF)', 'desc' => 'Versi cetak siap disimpan sebagai PDF dari browser (Ctrl+P → Save as PDF).', 'route' => route('exports.stock.print', ['days' => 30]), 'cta' => 'Buka Versi Cetak', 'color' => 'cyan', 'target' => '_blank'],
                ['title' => 'Daftar Purchase Order (CSV)', 'desc' => "Seluruh PO ({$purchaseOrderCount} dokumen) beserta status, item, dan total nilai.", 'route' => route('exports.po.csv'), 'cta' => 'Unduh CSV', 'color' => 'indigo', 'target' => null],
            ];
            $colorMap = ['emerald' => 'bg-emerald-50 text-emerald-600', 'cyan' => 'bg-cyan-50 text-cyan-600', 'indigo' => 'bg-indigo-50 text-indigo-600'];
        @endphp
        @foreach ($reports as $report)
            <div class="flex flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="mb-4 inline-flex h-11 w-11 items-center justify-center rounded-xl {{ $colorMap[$report['color']] }}">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                </span>
                <h3 class="text-sm font-semibold text-slate-900">{{ $report['title'] }}</h3>
                <p class="mt-1 flex-1 text-xs text-slate-500">{{ $report['desc'] }}</p>
                <a href="{{ $report['route'] }}" @if ($report['target']) target="{{ $report['target'] }}" @endif
                   class="mt-5 inline-flex justify-center rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-700">{{ $report['cta'] }}</a>
            </div>
        @endforeach
    </div>
@endsection
