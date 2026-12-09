@extends('layouts.app')

@section('title', 'Laporan Penjualan | PharmaPOS')
@section('breadcrumb', 'Home / Laporan / Penjualan')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Laporan Penjualan</h1>
            <p class="mt-1 text-sm text-slate-500">Ringkasan transaksi pada periode yang dipilih.</p>
        </div>
        <form method="GET" action="{{ route('reports.penjualan') }}" class="flex flex-wrap items-end gap-3">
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

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Pendapatan transaksi selesai</p>
            <p class="mt-2 text-2xl font-bold text-[#007A87]">Rp {{ number_format((float) $totalRevenue, 0, ',', '.') }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Transaksi selesai</p>
            <p class="mt-2 text-2xl font-bold text-slate-800">{{ number_format($completedCount) }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Pesanan menunggu diambil</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">{{ number_format($pendingCount) }}</p>
        </article>
    </div>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">Riwayat Transaksi</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[800px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nomor Transaksi</th>
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="px-5 py-3">Pelanggan</th>
                        <th class="px-5 py-3">Petugas</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($sales as $sale)
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $sale->transaction_number }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $sale->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $sale->customer?->name ?? 'Pelanggan umum' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $sale->cashier?->name ?? '-' }}</td>
                            <td class="px-5 py-3">
                                @php
                                    $statusLabel = $sale->status === 'completed' ? 'Selesai' : ($sale->status === 'pending_pickup' ? 'Menunggu diambil' : ucfirst(str_replace('_', ' ', $sale->status)));
                                @endphp
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $sale->status === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right font-semibold text-slate-800">Rp {{ number_format((float) $sale->total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Tidak ada transaksi penjualan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($sales->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $sales->links() }}</div>
        @endif
    </section>
</div>
@endsection
