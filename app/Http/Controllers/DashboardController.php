<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Item;
use App\Models\Penjualan;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isCashier = ! $user->hasRole('admin') && $user->hasRole('kasir');
        $lowStockCount = Item::query()
            ->where('is_active', true)
            ->whereColumn('stock', '<=', 'minimum_stock')
            ->count();
        $stockAlerts = Item::query()
            ->where('is_active', true)
            ->whereColumn('stock', '<=', 'minimum_stock')
            ->orderBy('stock')
            ->orderBy('name')
            ->limit(5)
            ->get(['id', 'name', 'stock', 'minimum_stock', 'unit']);

        if ($isCashier) {
            $salesToday = Penjualan::query()
                ->where('user_id', $user->id)
                ->where('status', 'completed')
                ->whereDate('created_at', today());

            $metrics = [
                ['label' => 'Transaksi Hari Ini', 'value' => (clone $salesToday)->count(), 'href' => route('kasir.penjualan')],
                ['label' => 'Pelanggan', 'value' => Customer::query()->count(), 'href' => route('master.customer.index')],
                ['label' => 'Item Aktif', 'value' => Item::query()->where('is_active', true)->count(), 'href' => route('barang.index')],
                ['label' => 'Perlu Restok', 'value' => $lowStockCount, 'href' => route('reports.stok')],
            ];
            $dailyIncome = (clone $salesToday)->sum('total');
        } else {
            $metrics = [
                ['label' => 'Pengguna Staf', 'value' => User::role(['admin', 'kasir'])->count(), 'href' => route('users.index')],
                ['label' => 'Supplier', 'value' => Supplier::query()->count(), 'href' => route('master.supplier.index')],
                ['label' => 'Pelanggan', 'value' => Customer::query()->count(), 'href' => route('master.customer.index')],
                ['label' => 'Item Aktif', 'value' => Item::query()->where('is_active', true)->count(), 'href' => route('barang.index')],
            ];
            $dailyIncome = Penjualan::query()
                ->where('status', 'completed')
                ->whereDate('created_at', today())
                ->sum('total');
        }

        return view($isCashier ? 'dashboard.kasir' : 'dashboard.index', [
            'user' => $user,
            'metrics' => $metrics,
            'stockAlerts' => $stockAlerts,
            'dailyIncome' => $dailyIncome,
        ]);
    }
}
