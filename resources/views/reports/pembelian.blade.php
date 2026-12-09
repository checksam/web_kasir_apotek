@extends('layouts.app')

@section('title', 'Laporan Pembelian | PharmaPOS')
@section('breadcrumb', 'Home / Laporan / Pembelian')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Laporan Pembelian</h1>
            <p class="mt-1 text-sm text-slate-500">Ringkasan pembelian berdasarkan tanggal transaksi.</p>
        </div>
        <form method="GET" action="{{ route('reports.pembelian') }}" class="flex flex-wrap items-end gap-3">
            <label class="text-xs font-medium text-slate-600">
                Dari tanggal
                <input type="date" name="start_date" value="{{ $startDate }}" class="mt-1 block rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="text-xs font-medium text-slate-600">
                Sampai tanggal
                <input type="date" name="end_date" value="{{ $endDate }}" class="mt-1 block rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <button type="submit" class="rounded-lg bg-[#007A87] px-4 py-2 text-sm font-semibold text-white hover:bg-[#005f6b]">Terapkan</button>
        </form>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Pengeluaran selesai</p>
            <p class="mt-2 text-2xl font-bold text-[#007A87]">Rp {{ number_format((float) $totalSpent, 0, ',', '.') }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Pembelian selesai</p>
            <p class="mt-2 text-2xl font-bold text-slate-800">{{ number_format($completedCount) }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Menunggu</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">{{ number_format($pendingCount) }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Unit diterima</p>
            <p class="mt-2 text-2xl font-bold text-slate-800">{{ number_format($totalItems) }}</p>
        </article>
    </div>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">Riwayat Pembelian</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nomor</th>
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="px-5 py-3">Supplier</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($purchases as $purchase)
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $purchase->purchase_number }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $purchase->purchase_date->format('d/m/Y') }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $purchase->supplier->name }}</td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $purchase->status === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ $purchase->status === 'completed' ? 'Selesai' : 'Menunggu' }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right font-semibold text-slate-800">Rp {{ number_format((float) $purchase->total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Tidak ada transaksi pembelian pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($purchases->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $purchases->links() }}</div>
        @endif
    </section>
</div>
@endsection
