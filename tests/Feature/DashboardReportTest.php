<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DashboardReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $adminRole = Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $kasirRole = Role::create(['name' => 'kasir', 'guard_name' => 'web']);

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->admin->assignRole($adminRole);
        $this->kasir = User::factory()->create(['role' => 'kasir']);
        $this->kasir->assignRole($kasirRole);
    }

    public function test_dashboard_uses_live_counts_and_stock_alerts(): void
    {
        Item::create([
            'item_code' => 'LOW-001',
            'name' => 'Item Stok Rendah',
            'category' => 'Tablet',
            'unit' => 'Pcs',
            'selling_price' => 10000,
            'harga_beli' => 5000,
            'stock' => 1,
            'minimum_stock' => 3,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Item Stok Rendah')
            ->assertSee('Rp 0')
            ->assertDontSee('Amoxicillin 250mg');

        $this->actingAs($this->kasir)
            ->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertSee('Item Stok Rendah')
            ->assertDontSee(route('users.index'))
            ->assertDontSee(route('master.supplier.index'));
    }

    public function test_login_page_has_email_input_and_no_inactive_recovery_link(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="email"', false)
            ->assertSee('type="email"', false)
            ->assertDontSee('Lupa sandi?');
    }

    public function test_inactive_account_is_rejected_with_an_account_status_message(): void
    {
        $inactiveUser = User::factory()->create([
            'email' => 'inactive@apotek.test',
            'is_active' => false,
        ]);
        $inactiveUser->assignRole('kasir');

        $this->from(route('login'))
            ->post(route('login.post'), [
                'email' => 'inactive@apotek.test',
                'password' => 'password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'Email atau kata sandi salah, atau akun tidak aktif.',
            ]);

        $this->assertGuest();
    }

    public function test_purchase_report_filters_database_records_and_totals(): void
    {
        $supplier = Supplier::create([
            'name' => 'Supplier Aktif',
            'contact_person' => 'Kontak',
            'phone' => '080000001',
            'address' => 'Alamat supplier',
            'is_active' => true,
        ]);
        Pembelian::create([
            'supplier_id' => $supplier->id,
            'user_id' => $this->admin->id,
            'purchase_number' => 'PO-REPORT-001',
            'purchase_date' => today()->toDateString(),
            'total' => 125000,
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('pembelian', ['purchase_number' => 'PO-REPORT-001']);
        $this->assertSame(1, Pembelian::query()
            ->whereDate('purchase_date', '>=', today()->startOfMonth()->toDateString())
            ->whereDate('purchase_date', '<=', today()->toDateString())
            ->count());

        $this->actingAs($this->admin)
            ->get(route('reports.pembelian', [
                'start_date' => today()->startOfMonth()->toDateString(),
                'end_date' => today()->toDateString(),
            ]))
            ->assertOk()
            ->assertViewHas('purchases', fn ($purchases) => $purchases->total() === 1)
            ->assertSee('PO-REPORT-001')
            ->assertSee('Supplier Aktif')
            ->assertSee('125.000')
            ->assertDontSee('2023-10-01');
    }

    public function test_cashier_sales_report_only_shows_their_transactions(): void
    {
        $otherStaff = User::factory()->create();
        $this->createSale($this->kasir, 'SALE-CASHIER-001');
        $this->createSale($otherStaff, 'SALE-OTHER-001');

        $this->actingAs($this->kasir)
            ->get(route('reports.penjualan'))
            ->assertOk()
            ->assertSee('SALE-CASHIER-001')
            ->assertDontSee('SALE-OTHER-001');
    }

    public function test_stock_report_filters_items_by_status_and_category(): void
    {
        Item::create([
            'item_code' => 'EMPTY-001',
            'name' => 'Barang Habis',
            'category' => 'Tablet',
            'unit' => 'Pcs',
            'selling_price' => 10000,
            'harga_beli' => 5000,
            'stock' => 0,
            'minimum_stock' => 2,
            'is_active' => true,
        ]);
        Item::create([
            'item_code' => 'SAFE-001',
            'name' => 'Barang Aman',
            'category' => 'Kapsul',
            'unit' => 'Pcs',
            'selling_price' => 10000,
            'harga_beli' => 5000,
            'stock' => 10,
            'minimum_stock' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($this->kasir)
            ->get(route('reports.stok', ['status' => 'empty', 'category' => 'Tablet']))
            ->assertOk()
            ->assertSee('Barang Habis')
            ->assertDontSee('Barang Aman');
    }

    private function createSale(User $cashier, string $transactionNumber): void
    {
        Penjualan::create([
            'transaction_number' => $transactionNumber,
            'user_id' => $cashier->id,
            'subtotal' => 10000,
            'discount' => 0,
            'tax' => 0,
            'packaging_fee' => 0,
            'total' => 10000,
            'amount_paid' => 10000,
            'change' => 0,
            'status' => 'completed',
        ]);
    }
}
