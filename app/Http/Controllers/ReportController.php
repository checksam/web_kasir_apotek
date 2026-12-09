<?php

namespace App\Http\Controllers;

use App\Models\DetailPembelian;
use App\Models\Item;
use App\Models\Pembelian;
use App\Models\Penjualan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function pembelian(Request $request): View
    {
        [$startDate, $endDate] = $this->dateRange($request);
        $purchases = Pembelian::query()
            ->with('supplier')
            ->whereDate('purchase_date', '>=', $startDate)
            ->whereDate('purchase_date', '<=', $endDate)
            ->latest('purchase_date')
            ->latest('id');

        $completed = (clone $purchases)->where('status', 'completed');
        $totalItems = DetailPembelian::query()
            ->whereHas('purchase', fn (Builder $query) => $query
                ->whereDate('purchase_date', '>=', $startDate)
                ->whereDate('purchase_date', '<=', $endDate)
                ->where('status', 'completed'))
            ->sum('quantity');
        $totalSpent = (clone $completed)->sum('total');
        $completedCount = (clone $completed)->count();
        $pendingCount = (clone $purchases)->where('status', 'pending')->count();
        $purchasePage = $purchases->paginate(15)->withQueryString();

        return view('reports.pembelian', [
            'purchases' => $purchasePage,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalSpent' => $totalSpent,
            'completedCount' => $completedCount,
            'pendingCount' => $pendingCount,
            'totalItems' => $totalItems,
        ]);
    }

    public function penjualan(Request $request): View
    {
        [$startDate, $endDate] = $this->dateRange($request);
        $sales = Penjualan::query()
            ->with(['customer', 'cashier'])
            ->whereBetween('created_at', [
                CarbonImmutable::parse($startDate)->startOfDay(),
                CarbonImmutable::parse($endDate)->endOfDay(),
            ]);

        if (! $request->user()->hasRole('admin')) {
            $sales->where('user_id', $request->user()->id);
        }

        $completed = (clone $sales)->where('status', 'completed');
        $totalRevenue = (clone $completed)->sum('total');
        $completedCount = (clone $completed)->count();
        $pendingCount = (clone $sales)->where('status', 'pending_pickup')->count();
        $salesPage = $sales->latest('created_at')->paginate(15)->withQueryString();

        return view('reports.penjualan', [
            'sales' => $salesPage,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalRevenue' => $totalRevenue,
            'completedCount' => $completedCount,
            'pendingCount' => $pendingCount,
        ]);
    }

    public function stok(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::in(Item::CATEGORIES)],
            'status' => ['nullable', Rule::in(['available', 'low', 'empty'])],
        ]);

        $summary = Item::query()
            ->where('is_active', true)
            ->selectRaw(
                'COUNT(*) as total_items,
                COALESCE(SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END), 0) as empty_items,
                COALESCE(SUM(CASE WHEN stock > 0 AND stock <= minimum_stock THEN 1 ELSE 0 END), 0) as low_items,
                COALESCE(SUM(stock * harga_beli), 0) as inventory_value'
            )
            ->first();

        $items = Item::query()
            ->where('is_active', true)
            ->when(filled($filters['search'] ?? null), function (Builder $query) use ($filters): void {
                $search = $filters['search'];
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('item_code', 'like', '%'.$search.'%')
                        ->orWhere('barcode', 'like', '%'.$search.'%');
                });
            })
            ->when(filled($filters['category'] ?? null), fn (Builder $query) => $query->where('category', $filters['category']))
            ->when(($filters['status'] ?? null) === 'available', fn (Builder $query) => $query->whereColumn('stock', '>', 'minimum_stock'))
            ->when(($filters['status'] ?? null) === 'low', fn (Builder $query) => $query->where('stock', '>', 0)->whereColumn('stock', '<=', 'minimum_stock'))
            ->when(($filters['status'] ?? null) === 'empty', fn (Builder $query) => $query->where('stock', 0))
            ->orderBy('stock')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('reports.stok', [
            'items' => $items,
            'filters' => $filters,
            'categories' => Item::CATEGORIES,
            'summary' => $summary,
        ]);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function dateRange(Request $request): array
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $startDate = $validated['start_date'] ?? today()->startOfMonth()->toDateString();
        $endDate = $validated['end_date'] ?? today()->toDateString();

        if ($startDate > $endDate) {
            throw ValidationException::withMessages([
                'end_date' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.',
            ]);
        }

        return [$startDate, $endDate];
    }
}
