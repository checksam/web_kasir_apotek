<?php

namespace Tests\Feature;

use App\Models\BatchObat;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Penjualan;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CustomerPortalTest extends TestCase
{
    use RefreshDatabase;

    private User $customerUser;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::create(['name' => 'pelanggan', 'guard_name' => 'web']);
        $this->customer = Customer::create([
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'address' => 'Jl. Apotek No. 1',
            'member_code' => 'CUS-TEST-001',
            'reward_points' => 1000,
            'membership_tier' => 'Regular Member',
        ]);
        $this->customerUser = User::factory()->create([
            'name' => $this->customer->name,
            'role' => 'pelanggan',
            'customer_id' => $this->customer->id,
        ]);
        $this->customerUser->assignRole($role);
    }

    public function test_customer_can_view_searchable_catalog_and_member_summary(): void
    {
        $item = $this->createItem([
            'name' => 'Paracetamol 500 mg',
            'manufacturer' => 'Kimia Farma',
            'description' => 'Membantu meredakan nyeri dan demam.',
            'search_keywords' => 'parasetamol sakit kepala flu',
        ]);
        $this->createBatch($item, 'BATCH-CATALOG');

        $this->actingAs($this->customerUser)
            ->get(route('pelanggan.dashboard', ['search' => 'Kimia Farma']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('CUS-TEST-001')
            ->assertSee('Regular Member')
            ->assertSee('Reward Poin')
            ->assertSee('Paracetamol 500 mg')
            ->assertSee('Kimia Farma');

        $this->actingAs($this->customerUser)
            ->get(route('pelanggan.dashboard', ['search' => 'sakit kepala']))
            ->assertOk()
            ->assertSee('Paracetamol 500 mg');

        $this->actingAs($this->customerUser)
            ->get(route('pelanggan.dashboard', ['category' => 'otc-flu']))
            ->assertOk()
            ->assertSee('Paracetamol 500 mg');
    }

    public function test_catalog_displays_the_provided_product_photos_for_matching_medicine_names(): void
    {
        $products = [
            'Amoxicillin 250mg' => 'images/products/amoxicillin-250mg.jpg',
            'OBH Combi Plus 100ml' => 'images/products/obh-combi-100ml.jpg',
            'Paracetamol 500mg' => 'images/products/paracetamol-500mg.jpg',
            'Vitamin C 1000mg' => 'images/products/vitamin-c-1000mg.jpg',
        ];

        foreach (array_keys($products) as $name) {
            $item = $this->createItem(['name' => $name]);
            $this->createBatch($item, 'BATCH-IMAGE-'.str_replace(' ', '-', $name));
        }

        $response = $this->actingAs($this->customerUser)->get(route('pelanggan.dashboard'));
        $response->assertOk();

        foreach ($products as $name => $imagePath) {
            $response->assertSee('src="'.asset($imagePath).'"', false)
                ->assertSee('alt="Kemasan '.$name.'"', false);
            $this->assertFileExists(public_path($imagePath));
        }
    }

    public function test_customer_can_add_update_and_remove_cart_items_in_session(): void
    {
        $item = $this->createItem();
        $this->createBatch($item, 'BATCH-CART');

        $this->actingAs($this->customerUser)
            ->postJson(route('pelanggan.cart.add'), ['item_id' => $item->id])
            ->assertOk()
            ->assertJsonPath('cart.count', 1)
            ->assertJsonPath('cart.items.0.quantity', 1);

        $this->patchJson(route('pelanggan.cart.update', $item), ['quantity' => 3])
            ->assertOk()
            ->assertJsonPath('cart.count', 3)
            ->assertJsonPath('cart.subtotal', '30000.00');

        $this->deleteJson(route('pelanggan.cart.remove', $item))
            ->assertOk()
            ->assertJsonPath('cart.count', 0);

        $this->assertSame([], session('customer_cart'));
    }

    public function test_customer_checkout_locks_fifo_stock_records_points_and_creates_pickup_order(): void
    {
        $item = $this->createItem([
            'selling_price' => '10000.00',
            'promo_price' => '8000.00',
            'stock' => 6,
        ]);
        $olderBatch = $this->createBatch($item, 'BATCH-CHECKOUT-OLD', 2, today()->subDays(10));
        $newerBatch = $this->createBatch($item, 'BATCH-CHECKOUT-NEW', 4, today()->subDays(2));
        Setting::create([
            'pharmacy_name' => 'Apotek Test',
            'vat_percent' => '11.00',
            'default_packaging_fee' => 1000,
        ]);

        $this->actingAs($this->customerUser)
            ->postJson(route('pelanggan.cart.add'), ['item_id' => $item->id, 'quantity' => 3])
            ->assertOk();
        $this->postJson(route('pelanggan.cart.redeem'), ['points' => 100])
            ->assertOk()
            ->assertJsonPath('cart.loyalty_discount', '2000.00');

        $this->post(route('pelanggan.checkout'))
            ->assertRedirect(route('pelanggan.dashboard'))
            ->assertSessionHas('order_status');

        $sale = Penjualan::with('details')->firstOrFail();
        $this->assertSame($this->customer->id, $sale->customer_id);
        $this->assertSame($this->customerUser->id, $sale->user_id);
        $this->assertSame('pending_pickup', $sale->status);
        $this->assertSame('24000.00', $sale->subtotal);
        $this->assertSame('2000.00', $sale->discount);
        $this->assertSame(100, $sale->loyalty_points_redeemed);
        $this->assertSame('2000.00', $sale->loyalty_discount);
        $this->assertSame('1000.00', $sale->packaging_fee);
        $this->assertSame('23000.00', $sale->total);
        $this->assertSame('0.00', $sale->amount_paid);
        $this->assertSame(2, $sale->details->count());
        $this->assertSame($olderBatch->id, $sale->details[0]->batch_obat_id);
        $this->assertSame($newerBatch->id, $sale->details[1]->batch_obat_id);
        $this->assertSame('8000.00', $sale->details[0]->unit_price);
        $this->assertSame(0, $olderBatch->fresh()->quantity);
        $this->assertSame(3, $newerBatch->fresh()->quantity);
        $this->assertSame(3, $item->fresh()->stock);
        $this->assertSame(900, $this->customer->fresh()->reward_points);
        $this->assertNull(session('customer_cart'));
    }

    public function test_stale_stock_and_prescription_items_are_not_orderable(): void
    {
        $item = $this->createItem(['stock' => 1]);
        $batch = $this->createBatch($item, 'BATCH-STALE', 1);
        $controlled = $this->createItem([
            'item_code' => 'RX-ONLY',
            'name' => 'Obat Keras',
            'is_controlled' => true,
        ]);
        $this->createBatch($controlled, 'BATCH-RX');

        $this->actingAs($this->customerUser)
            ->postJson(route('pelanggan.cart.add'), ['item_id' => $controlled->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('item_id');

        $this->postJson(route('pelanggan.cart.add'), ['item_id' => $item->id])
            ->assertOk();
        $batch->update(['quantity' => 0]);

        $this->from(route('pelanggan.dashboard'))
            ->post(route('pelanggan.checkout'))
            ->assertRedirect(route('pelanggan.dashboard'))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('penjualan', 0);
        $this->assertSame(1000, $this->customer->fresh()->reward_points);
    }

    public function test_only_linked_customer_accounts_can_use_customer_order_routes(): void
    {
        $unlinkedUser = User::factory()->create(['role' => 'pelanggan', 'customer_id' => null]);
        $unlinkedUser->assignRole($this->customerUser->getRoleNames()->first());

        $this->actingAs($unlinkedUser)
            ->get(route('pelanggan.dashboard'))
            ->assertForbidden();

        $this->actingAs($unlinkedUser)
            ->postJson(route('pelanggan.checkout'))
            ->assertForbidden();
    }

    private function createItem(array $overrides = []): Item
    {
        static $counter = 0;
        $counter++;

        return Item::create(array_merge([
            'item_code' => 'MED-CUSTOMER-'.$counter,
            'name' => 'Obat Pelanggan '.$counter,
            'category' => 'Tablet',
            'unit' => 'strip',
            'selling_price' => '10000.00',
            'harga_beli' => '6000.00',
            'stock' => 10,
            'minimum_stock' => 2,
            'is_controlled' => false,
            'is_active' => true,
        ], $overrides));
    }

    private function createBatch(Item $item, string $batchNumber, int $quantity = 10, mixed $receivedAt = null): BatchObat
    {
        return BatchObat::create([
            'item_id' => $item->id,
            'batch_number' => $batchNumber,
            'quantity' => $quantity,
            'received_at' => $receivedAt ?? today(),
            'expiration_date' => today()->addYear(),
        ]);
    }
}
