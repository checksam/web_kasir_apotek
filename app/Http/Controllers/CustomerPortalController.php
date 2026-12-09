<?php

namespace App\Http\Controllers;

use App\Models\BatchObat;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Penjualan;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerPortalController extends Controller
{
    private const POINT_VALUE_CENTS = 2000;

    private const POINT_REDEMPTION_STEP = 50;

    private const PAGE_SIZE = 18;

    private const CATEGORIES = [
        'all' => 'Semua Kategori',
        'otc-flu' => 'Obat Bebas & Flu',
        'vitamins' => 'Vitamin & Daya Tahan',
        'digestive' => 'Saluran Pencernaan',
        'prescription' => 'Obat Resep/Keras',
        'mother-child' => 'Ibu & Anak',
        'care' => 'Perawatan',
    ];

    private const CATEGORY_TERMS = [
        'otc-flu' => ['flu', 'batuk', 'pilek', 'demam', 'paracetamol', 'parasetamol'],
        'vitamins' => ['vitamin', 'suplemen', 'imun', 'daya tahan', 'multivitamin'],
        'digestive' => ['pencernaan', 'antasida', 'antacid', 'maag', 'lambung', 'diare', 'konstipasi'],
        'mother-child' => ['ibu', 'anak', 'bayi', 'balita', 'infant', 'kids'],
        'care' => ['perawatan', 'kasa', 'masker', 'antiseptik', 'termometer', 'alat kesehatan'],
    ];

    public function index(Request $request): View
    {
        $customer = $this->customer($request);
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'in:'.implode(',', array_keys(self::CATEGORIES))],
            'sort' => ['nullable', 'string', 'in:relevant,price_asc,price_desc,name'],
        ]);
        $search = trim($validated['search'] ?? '');
        $category = $validated['category'] ?? 'all';
        $sort = $validated['sort'] ?? 'relevant';

        $productsQuery = Item::query()
            ->where('is_active', true)
            ->withSum([
                'batches as sellable_stock' => function ($query): void {
                    $query->where('quantity', '>', 0)
                        ->where(function ($query): void {
                            $query->whereNull('expiration_date')
                                ->orWhereDate('expiration_date', '>=', today());
                        });
                },
            ], 'quantity')
            ->whereHas('batches', function ($query): void {
                $query->where('quantity', '>', 0)
                    ->where(function ($query): void {
                        $query->whereNull('expiration_date')
                            ->orWhereDate('expiration_date', '>=', today());
                    });
            });

        if ($search !== '') {
            $this->applySearch($productsQuery, $search);
        }

        $this->applyCategory($productsQuery, $category);

        match ($sort) {
            'price_asc' => $productsQuery->orderByRaw('COALESCE(promo_price, selling_price) asc')->orderBy('name'),
            'price_desc' => $productsQuery->orderByRaw('COALESCE(promo_price, selling_price) desc')->orderBy('name'),
            'name' => $productsQuery->orderBy('name'),
            default => $productsQuery->orderBy('name'),
        };

        $products = $productsQuery->paginate(self::PAGE_SIZE)->withQueryString();
        $packagingFee = (int) (Setting::query()->value('default_packaging_fee') ?? 0);
        $cart = $this->cartSnapshot($customer, $packagingFee);

        return view('customer.portal', [
            'customer' => $customer,
            'products' => $products,
            'categories' => self::CATEGORIES,
            'search' => $search,
            'category' => $category,
            'sort' => $sort,
            'cart' => $cart,
            'packagingFee' => $packagingFee,
            'cartUrl' => route('pelanggan.cart.add'),
            'checkoutUrl' => route('pelanggan.checkout'),
        ]);
    }

    public function addToCart(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $item = $this->availableItem((int) $validated['item_id']);
        $cart = $request->session()->get('customer_cart', []);
        $quantity = (int) ($cart[$item->id] ?? 0) + (int) ($validated['quantity'] ?? 1);
        $this->ensureAvailableQuantity($item, $quantity);
        $cart[$item->id] = $quantity;
        $request->session()->put('customer_cart', $cart);

        return $this->cartResponse($request, 'Produk ditambahkan ke keranjang.');
    }

    public function updateCart(Request $request, Item $item): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:100'],
        ]);
        $cart = $request->session()->get('customer_cart', []);
        $quantity = (int) $validated['quantity'];

        if ($quantity === 0) {
            unset($cart[$item->id]);
        } else {
            $availableItem = $this->availableItem($item->id);
            $this->ensureAvailableQuantity($availableItem, $quantity);
            $cart[$item->id] = $quantity;
        }

        $request->session()->put('customer_cart', $cart);
        $this->normalizeRedeemedPoints($this->customer($request));

        return $this->cartResponse($request, 'Keranjang diperbarui.');
    }

    public function removeFromCart(Request $request, Item $item): JsonResponse|RedirectResponse
    {
        $cart = $request->session()->get('customer_cart', []);
        unset($cart[$item->id]);
        $request->session()->put('customer_cart', $cart);
        $this->normalizeRedeemedPoints($this->customer($request));

        return $this->cartResponse($request, 'Produk dihapus dari keranjang.');
    }

    public function clearCart(Request $request): JsonResponse|RedirectResponse
    {
        $request->session()->forget(['customer_cart', 'customer_points_to_redeem']);

        return $this->cartResponse($request, 'Keranjang dikosongkan.');
    }

    public function redeemPoints(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'points' => ['required', 'integer', 'min:0', 'max:100000000'],
        ]);
        $points = (int) $validated['points'];
        $customer = $this->customer($request);
        $snapshot = $this->cartSnapshot($customer, 0);

        if ($points > 0) {
            if ($points % self::POINT_REDEMPTION_STEP !== 0) {
                throw ValidationException::withMessages([
                    'points' => 'Penukaran poin harus dalam kelipatan 50 poin.',
                ]);
            }

            if ($points > $customer->reward_points) {
                throw ValidationException::withMessages([
                    'points' => 'Saldo poin Anda tidak mencukupi.',
                ]);
            }

            $maximumPoints = intdiv($snapshot['subtotal_cents'], self::POINT_VALUE_CENTS);
            $maximumPoints -= $maximumPoints % self::POINT_REDEMPTION_STEP;
            if ($points > $maximumPoints) {
                throw ValidationException::withMessages([
                    'points' => 'Poin yang ditukar melebihi nilai subtotal pesanan.',
                ]);
            }
        }

        $request->session()->put('customer_points_to_redeem', $points);

        return $this->cartResponse(
            $request,
            $points > 0 ? 'Poin berhasil dipasang pada pesanan.' : 'Penukaran poin dibatalkan.',
        );
    }

    public function checkout(Request $request): RedirectResponse
    {
        $customer = $this->customer($request);
        $cart = $request->session()->get('customer_cart', []);
        if (! is_array($cart) || $cart === []) {
            throw ValidationException::withMessages([
                'cart' => 'Keranjang masih kosong.',
            ]);
        }

        $requestedPoints = (int) $request->session()->get('customer_points_to_redeem', 0);
        $sale = DB::transaction(function () use ($cart, $customer, $requestedPoints, $request): Penjualan {
            $lockedCustomer = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            $itemIds = collect($cart)
                ->filter(fn ($quantity) => is_numeric($quantity) && (int) $quantity > 0)
                ->keys()
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values();

            if ($itemIds->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Keranjang tidak memiliki produk yang valid.']);
            }

            $items = Item::query()
                ->whereIn('id', $itemIds)
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($items->count() !== $itemIds->count()) {
                throw ValidationException::withMessages([
                    'cart' => 'Sebagian produk tidak lagi tersedia. Silakan perbarui keranjang.',
                ]);
            }

            $batches = BatchObat::query()
                ->whereIn('item_id', $itemIds)
                ->where('quantity', '>', 0)
                ->where(function ($query): void {
                    $query->whereNull('expiration_date')
                        ->orWhereDate('expiration_date', '>=', today());
                })
                ->orderBy('item_id')
                ->orderBy('received_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->groupBy('item_id');

            $allocations = [];
            $subtotalCents = 0;
            foreach ($itemIds as $itemId) {
                $item = $items->get($itemId);
                if ($item->is_controlled) {
                    throw ValidationException::withMessages([
                        'cart' => "{$item->name} memerlukan resep dan tidak dapat dipesan melalui portal ini.",
                    ]);
                }

                $quantity = (int) $cart[$itemId];
                if ($quantity < 1 || $quantity > 100) {
                    throw ValidationException::withMessages([
                        'cart' => "Jumlah {$item->name} tidak valid. Ubah keranjang dan coba lagi.",
                    ]);
                }

                $itemBatches = $batches->get($itemId, collect());
                $available = $itemBatches->sum('quantity');
                if ($available < $quantity) {
                    throw ValidationException::withMessages([
                        'cart' => "Stok {$item->name} berubah. Tersedia {$available}, dibutuhkan {$quantity}.",
                    ]);
                }

                $price = self::effectivePrice($item);
                $unitPriceCents = self::decimalToCents($price);
                $subtotalCents += $unitPriceCents * $quantity;
                $remaining = $quantity;
                foreach ($itemBatches as $batch) {
                    if ($remaining === 0) {
                        break;
                    }

                    $taken = min($remaining, $batch->quantity);
                    if ($taken > 0) {
                        $allocations[] = [
                            'item_id' => $itemId,
                            'batch' => $batch,
                            'quantity' => $taken,
                            'unit_price_cents' => $unitPriceCents,
                        ];
                        $remaining -= $taken;
                    }
                }
            }

            if ($requestedPoints > $lockedCustomer->reward_points
                || $requestedPoints % self::POINT_REDEMPTION_STEP !== 0) {
                throw ValidationException::withMessages([
                    'points' => 'Saldo poin berubah atau jumlah penukaran tidak valid. Silakan tukar poin kembali.',
                ]);
            }

            $loyaltyDiscountCents = $requestedPoints * self::POINT_VALUE_CENTS;
            if ($loyaltyDiscountCents > $subtotalCents) {
                throw ValidationException::withMessages([
                    'points' => 'Nilai penukaran poin melebihi subtotal pesanan.',
                ]);
            }

            $packagingFeeCents = (int) (Setting::query()->value('default_packaging_fee') ?? 0) * 100;
            $totalCents = $subtotalCents - $loyaltyDiscountCents + $packagingFeeCents;
            $sale = Penjualan::create([
                'transaction_number' => 'ORD-'.Str::upper((string) Str::ulid()),
                'user_id' => $request->user()->id,
                'customer_id' => $lockedCustomer->id,
                'subtotal' => self::centsToDecimal($subtotalCents),
                'discount' => self::centsToDecimal($loyaltyDiscountCents),
                'loyalty_points_redeemed' => $requestedPoints,
                'loyalty_discount' => self::centsToDecimal($loyaltyDiscountCents),
                'tax' => '0.00',
                'packaging_fee' => self::centsToDecimal($packagingFeeCents),
                'total' => self::centsToDecimal($totalCents),
                'amount_paid' => '0.00',
                'change' => '0.00',
                'status' => 'pending_pickup',
            ]);

            foreach ($allocations as $allocation) {
                $batch = $allocation['batch'];
                $batch->decrement('quantity', $allocation['quantity']);
                $sale->details()->create([
                    'item_id' => $allocation['item_id'],
                    'batch_obat_id' => $batch->id,
                    'quantity' => $allocation['quantity'],
                    'unit_price' => self::centsToDecimal($allocation['unit_price_cents']),
                    'subtotal' => self::centsToDecimal($allocation['unit_price_cents'] * $allocation['quantity']),
                ]);
            }

            foreach ($items as $item) {
                $item->update(['stock' => $item->batches()->sum('quantity')]);
            }

            if ($requestedPoints > 0) {
                $lockedCustomer->decrement('reward_points', $requestedPoints);
            }

            return $sale;
        });

        $request->session()->forget(['customer_cart', 'customer_points_to_redeem']);

        return redirect()->route('pelanggan.dashboard')
            ->with('order_status', 'Pesanan '.$sale->transaction_number.' berhasil dibuat. Silakan ambil di apotek.');
    }

    private function customer(Request $request): Customer
    {
        $customer = $request->user()->customer;
        abort_unless($customer, 403, 'Akun ini belum terhubung dengan data pelanggan.');

        return $customer;
    }

    private function availableItem(int $itemId): Item
    {
        $item = Item::query()
            ->whereKey($itemId)
            ->where('is_active', true)
            ->withSum([
                'batches as sellable_stock' => function ($query): void {
                    $query->where('quantity', '>', 0)
                        ->where(function ($query): void {
                            $query->whereNull('expiration_date')
                                ->orWhereDate('expiration_date', '>=', today());
                        });
                },
            ], 'quantity')
            ->first();

        if (! $item || $item->is_controlled || (int) $item->sellable_stock < 1) {
            throw ValidationException::withMessages([
                'item_id' => 'Produk ini tidak tersedia untuk pemesanan pelanggan.',
            ]);
        }

        return $item;
    }

    private function ensureAvailableQuantity(Item $item, int $quantity): void
    {
        if ($quantity > (int) $item->sellable_stock || $quantity > 100) {
            throw ValidationException::withMessages([
                'quantity' => "Jumlah melebihi stok tersedia ({$item->sellable_stock}).",
            ]);
        }
    }

    private function cartResponse(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if (! $request->expectsJson()) {
            return redirect()->route('pelanggan.dashboard')->with('order_status', $message);
        }

        $customer = $this->customer($request);
        $packagingFee = (int) (Setting::query()->value('default_packaging_fee') ?? 0);

        return response()->json([
            'message' => $message,
            'cart' => $this->cartSnapshot($customer, $packagingFee),
        ]);
    }

    private function cartSnapshot(Customer $customer, int $packagingFee): array
    {
        $cart = request()->session()->get('customer_cart', []);
        if (! is_array($cart)) {
            $cart = [];
        }

        $cart = collect($cart)
            ->filter(fn ($quantity) => is_numeric($quantity) && (int) $quantity > 0)
            ->mapWithKeys(fn ($quantity, $id): array => [(int) $id => (int) $quantity])
            ->all();

        $items = Item::query()
            ->whereIn('id', array_keys($cart))
            ->where('is_active', true)
            ->withSum([
                'batches as sellable_stock' => function ($query): void {
                    $query->where('quantity', '>', 0)
                        ->where(function ($query): void {
                            $query->whereNull('expiration_date')
                                ->orWhereDate('expiration_date', '>=', today());
                        });
                },
            ], 'quantity')
            ->get()
            ->keyBy('id');

        $lines = [];
        $subtotalCents = 0;
        foreach ($cart as $itemId => $quantity) {
            $item = $items->get($itemId);
            if (! $item || $item->is_controlled) {
                continue;
            }

            $price = self::effectivePrice($item);
            $unitPriceCents = self::decimalToCents($price);
            $lineCents = $unitPriceCents * $quantity;
            $subtotalCents += $lineCents;
            $lines[] = [
                'id' => $item->id,
                'name' => $item->name,
                'unit' => $item->unit ?? 'pcs',
                'quantity' => $quantity,
                'price' => $price,
                'line_total' => self::centsToDecimal($lineCents),
                'sellable_stock' => (int) $item->sellable_stock,
            ];
        }

        $requestedPoints = (int) request()->session()->get('customer_points_to_redeem', 0);
        $maximumPoints = intdiv($subtotalCents, self::POINT_VALUE_CENTS);
        $maximumPoints -= $maximumPoints % self::POINT_REDEMPTION_STEP;
        $appliedPoints = min($requestedPoints, $customer->reward_points, $maximumPoints);
        $appliedPoints -= $appliedPoints % self::POINT_REDEMPTION_STEP;
        request()->session()->put('customer_points_to_redeem', $appliedPoints);

        $discountCents = $appliedPoints * self::POINT_VALUE_CENTS;
        $packagingCents = $lines === [] ? 0 : $packagingFee * 100;

        return [
            'items' => $lines,
            'count' => array_sum(array_column($lines, 'quantity')),
            'points_balance' => $customer->reward_points,
            'points_redeemed' => $appliedPoints,
            'subtotal' => self::centsToDecimal($subtotalCents),
            'loyalty_discount' => self::centsToDecimal($discountCents),
            'packaging_fee' => self::centsToDecimal($packagingCents),
            'total' => self::centsToDecimal($subtotalCents - $discountCents + $packagingCents),
            'subtotal_cents' => $subtotalCents,
        ];
    }

    private function normalizeRedeemedPoints(Customer $customer): void
    {
        $this->cartSnapshot($customer, 0);
    }

    private function applySearch($query, string $search): void
    {
        $query->where(function ($query) use ($search): void {
            foreach (['name', 'item_code', 'barcode', 'manufacturer', 'package_size', 'description', 'search_keywords', 'category'] as $index => $column) {
                $method = $index === 0 ? 'where' : 'orWhere';
                $query->{$method}($column, 'like', '%'.$search.'%');
            }
        });
    }

    private function applyCategory($query, string $category): void
    {
        if ($category === 'all') {
            return;
        }

        if ($category === 'prescription') {
            $query->where('is_controlled', true);

            return;
        }

        if ($category === 'otc-flu') {
            $query->where('is_controlled', false)
                ->where(function ($query): void {
                    $query->where('category', 'Obat Bebas & Flu')
                        ->orWhere(function ($query): void {
                            $this->applyTerms($query, self::CATEGORY_TERMS['otc-flu']);
                        });
                });

            return;
        }

        if ($category === 'vitamins') {
            $query->where(function ($query): void {
                $query->where('category', 'Suplemen')
                    ->orWhere(function ($query): void {
                        $this->applyTerms($query, self::CATEGORY_TERMS['vitamins']);
                    });
            });

            return;
        }

        if ($category === 'care') {
            $query->where(function ($query): void {
                $query->where('category', 'Alat Kesehatan')
                    ->orWhere(function ($query): void {
                        $this->applyTerms($query, self::CATEGORY_TERMS['care']);
                    });
            });

            return;
        }

        if (isset(self::CATEGORY_TERMS[$category])) {
            $this->applyTerms($query, self::CATEGORY_TERMS[$category]);
        }
    }

    private function applyTerms($query, array $terms): void
    {
        $query->where(function ($query) use ($terms): void {
            $first = true;
            foreach ($terms as $termIndex => $term) {
                foreach (['name', 'category', 'manufacturer', 'description', 'search_keywords'] as $columnIndex => $column) {
                    $method = $first ? 'where' : 'orWhere';
                    $query->{$method}($column, 'like', '%'.$term.'%');
                    $first = false;
                }
            }
        });
    }

    private static function effectivePrice(Item $item): string
    {
        if ($item->promo_price !== null && (float) $item->promo_price > 0 && (float) $item->promo_price < (float) $item->selling_price) {
            return (string) $item->promo_price;
        }

        return (string) $item->selling_price;
    }

    private static function decimalToCents(string|int|float $value): int
    {
        $decimal = (string) $value;
        [$whole, $fraction] = array_pad(explode('.', $decimal, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private static function centsToDecimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
