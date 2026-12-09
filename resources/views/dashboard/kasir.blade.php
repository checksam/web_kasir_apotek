@extends('layouts.app')

@section('title', 'Dashboard Kasir | PharmaPOS')
@section('breadcrumb', 'Home / Dashboard')

@section('content')
<div class="space-y-6">
    <div>
        <p class="text-sm font-medium text-[#007A87]">Selamat datang, {{ $user->name }}</p>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Dashboard Kasir</h1>
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($metrics as $metric)
            <section class="overflow-hidden rounded-lg border border-slate-200 border-t-4 border-t-[#007A87] bg-white shadow-sm">
                <div class="p-5">
                    <p class="text-4xl font-bold tracking-tight text-slate-800">{{ number_format($metric['value']) }}</p>
                    <h2 class="mt-1 text-sm font-medium text-slate-500">{{ $metric['label'] }}</h2>
                </div>
                <a href="{{ $metric['href'] }}" class="flex items-center justify-center gap-2 border-t border-slate-100 bg-slate-50 px-4 py-2.5 text-xs font-medium text-[#007A87] hover:bg-slate-100">
                    Buka <span aria-hidden="true">&rarr;</span>
                </a>
            </section>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="overflow-hidden rounded-lg border border-slate-200 border-t-4 border-t-rose-500 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-bold text-slate-800">Stok Menipis atau Habis</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($stockAlerts as $item)
                    <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                        <div>
                            <p class="text-sm font-medium text-slate-700">{{ $item->name }}</p>
                            <p class="text-xs text-slate-500">Stok minimum {{ $item->minimum_stock }} {{ $item->unit }}</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700">
                            {{ $item->stock }} {{ $item->unit }} tersisa
                        </span>
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada item aktif dengan stok menipis.</p>
                @endforelse
            </div>
        </section>

        <section class="overflow-hidden rounded-lg border border-slate-200 border-t-4 border-t-[#007A87] bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-bold text-slate-800">Omzet Penjualan Hari Ini</h2>
            </div>
            <div class="flex min-h-[150px] flex-col items-center justify-center p-8 text-center">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Transaksi selesai milik Anda</p>
                <p class="mt-2 text-4xl font-bold tracking-tight text-[#007A87]">
                    Rp {{ number_format((float) $dailyIncome, 0, ',', '.') }}
                </p>
            </div>
        </section>
    </div>
</div>
@endsection
