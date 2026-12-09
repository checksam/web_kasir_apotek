@extends('layouts.app')

@section('title', 'Laporan Stok | PharmaPOS')
@section('breadcrumb', 'Home / Laporan / Stok')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Laporan Stok &amp; Inventaris</h1>
        <p class="mt-1 text-sm text-slate-500">Persediaan item aktif dan batas minimum stok yang tersimpan di sistem.</p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Item aktif</p>
            <p class="mt-2 text-2xl font-bold text-[#007A87]">{{ number_format($summary->total_items) }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Stok menipis</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">{{ number_format($summary->low_items) }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Stok habis</p>
            <p class="mt-2 text-2xl font-bold text-rose-600">{{ number_format($summary->empty_items) }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Perkiraan nilai stok (harga beli)</p>
            <p class="mt-2 text-2xl font-bold text-slate-800">Rp {{ number_format((float) $summary->inventory_value, 0, ',', '.') }}</p>
        </article>
    </div>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <form method="GET" action="{{ route('reports.stok') }}" class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:flex-wrap">
            <label class="sr-only" for="stock-search">Cari barang</label>
            <input id="stock-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama, kode, atau barcode" class="min-w-56 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <label class="sr-only" for="stock-category">Kategori</label>
            <select id="stock-category" name="category" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                @endforeach
            </select>
            <label class="sr-only" for="stock-status">Status stok</label>
            <select id="stock-status" name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua status</option>
                <option value="available" @selected(($filters['status'] ?? '') === 'available')>Aman</option>
                <option value="low" @selected(($filters['status'] ?? '') === 'low')>Menipis</option>
                <option value="empty" @selected(($filters['status'] ?? '') === 'empty')>Habis</option>
            </select>
            <button type="submit" class="rounded-lg bg-[#007A87] px-4 py-2 text-sm font-semibold text-white hover:bg-[#005f6b]">Terapkan</button>
            @if ($filters !== [])
                <a href="{{ route('reports.stok') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[750px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Kode</th>
                        <th class="px-5 py-3">Nama Barang</th>
                        <th class="px-5 py-3">Kategori</th>
                        <th class="px-5 py-3 text-right">Stok</th>
                        <th class="px-5 py-3 text-right">Minimum</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        @php
                            $stockLabel = $item->stock === 0 ? 'Habis' : ($item->stock <= $item->minimum_stock ? 'Menipis' : 'Aman');
                            $stockClass = $item->stock === 0 ? 'bg-rose-50 text-rose-700' : ($item->stock <= $item->minimum_stock ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700');
                        @endphp
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-700">{{ $item->item_code }}</td>
                            <td class="px-5 py-3 text-slate-800">{{ $item->name }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->category }}</td>
                            <td class="px-5 py-3 text-right text-slate-700">{{ number_format($item->stock) }} {{ $item->unit }}</td>
                            <td class="px-5 py-3 text-right text-slate-600">{{ number_format($item->minimum_stock) }} {{ $item->unit }}</td>
                            <td class="px-5 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $stockClass }}">{{ $stockLabel }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Tidak ada barang yang cocok dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $items->links() }}</div>
        @endif
    </section>
</div>
@endsection
