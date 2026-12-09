@extends('layouts.app')

@section('title', 'Data Pelanggan | PharmaPOS')
@section('breadcrumb', 'Home / Customer')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#006680]">Data Pelanggan</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola akun member dan poin loyalitas pelanggan.</p>
        </div>
        @role('admin')
        <a href="{{ route('customers.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#006680] px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-colors hover:bg-[#004d60]">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
            </svg>
            Tambah Pelanggan
        </a>
        @endrole
    </div>

    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->has('customer'))
        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first('customer') }}</div>
    @endif

    <form method="GET" action="{{ route('master.customer.index') }}" role="search" class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <label for="customer-search" class="sr-only">Cari pelanggan</label>
        <input id="customer-search" name="search" type="text" value="{{ $search }}" placeholder="Cari nama, no. telepon, ID member, atau email..." class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm focus:border-[#006680] focus:outline-none focus:ring-2 focus:ring-[#006680]/20 sm:max-w-lg">
        <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">Cari</button>
        @if ($search !== '')
            <a href="{{ route('master.customer.index') }}" class="text-sm font-medium text-[#006680] hover:underline">Reset</a>
        @endif
    </form>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-600">
                        <th class="px-5 py-3.5">Pelanggan / ID Member</th>
                        <th class="px-5 py-3.5">Kontak & Akun Login</th>
                        <th class="px-5 py-3.5">Poin / Tier</th>
                        <th class="px-5 py-3.5">Status Akun</th>
                        @role('admin')<th class="px-5 py-3.5 text-center">Aksi</th>@endrole
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($customers as $customer)
                        <tr class="align-top transition-colors hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-900">{{ $customer->name }}</div>
                                <div class="mt-1 text-xs text-slate-500">{{ $customer->member_code }}</div>
                                @if ($customer->address)
                                    <div class="mt-1 max-w-xs text-xs text-slate-500">{{ $customer->address }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-600">
                                <div>{{ $customer->phone }}</div>
                                <div class="mt-1 text-xs text-slate-500">{{ $customer->user?->email ?? 'Belum ada akun login' }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800">{{ number_format($customer->reward_points) }} poin</div>
                                <div class="mt-1 text-xs text-slate-500">{{ $customer->membership_tier }}</div>
                            </td>
                            <td class="px-5 py-4">
                                @if ($customer->user?->is_active)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Aktif</span>
                                @elseif ($customer->user)
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Nonaktif</span>
                                @else
                                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">Belum terhubung</span>
                                @endif
                            </td>
                            @role('admin')
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-center gap-3">
                                    <a href="{{ route('customers.edit', $customer) }}" class="font-medium text-[#006680] hover:underline">Edit</a>
                                    <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Hapus data pelanggan ini? Akun login terkait juga akan dihapus.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-medium text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </div>
                            </td>
                            @endrole
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->hasRole('admin') ? 5 : 4 }}" class="px-5 py-10 text-center text-sm text-slate-500">
                                Belum ada data pelanggan yang cocok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-200 px-5 py-3.5 text-sm text-slate-500 sm:flex-row">
            <span>Menampilkan {{ $customers->firstItem() ?? 0 }}-{{ $customers->lastItem() ?? 0 }} dari {{ $customers->total() }} pelanggan</span>
            {{ $customers->links() }}
        </div>
    </div>
</div>
@endsection
