<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Penjualan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        Role::create(['name' => 'kasir', 'guard_name' => 'web']);
        Role::create(['name' => 'pelanggan', 'guard_name' => 'web']);

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->admin->assignRole('admin');

        $this->kasir = User::factory()->create(['role' => 'kasir']);
        $this->kasir->assignRole('kasir');
    }

    public function test_admin_can_create_customer_account_and_customer_can_login_with_email(): void
    {
        $this->actingAs($this->admin)
            ->post(route('customers.store'), [
                'name' => 'Dina Pelanggan',
                'phone' => '081234567890',
                'email' => 'dina@example.test',
                'address' => 'Jl. Sehat No. 1',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
                'reward_points' => '250',
                'membership_tier' => 'Gold Member',
                'is_active' => '1',
            ])
            ->assertRedirect(route('master.customer.index'))
            ->assertSessionHas('status');

        $customer = Customer::with('user')->firstOrFail();
        $user = $customer->user;

        $this->assertSame('Dina Pelanggan', $customer->name);
        $this->assertSame('081234567890', $customer->phone);
        $this->assertSame(250, $customer->reward_points);
        $this->assertSame('Gold Member', $customer->membership_tier);
        $this->assertSame('pelanggan', $user->getRoleNames()->first());
        $this->assertSame($customer->id, $user->customer_id);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertNotSame('rahasia123', $user->password);

        auth()->logout();
        $this->post(route('login.post'), [
            'email' => 'dina@example.test',
            'password' => 'rahasia123',
        ])->assertRedirect(route('pelanggan.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_can_update_customer_profile_points_password_and_account_status(): void
    {
        $customer = Customer::create([
            'name' => 'Customer Lama',
            'phone' => '081111111111',
            'reward_points' => 50,
            'membership_tier' => 'Regular Member',
        ]);
        $user = User::factory()->create([
            'name' => $customer->name,
            'email' => 'lama@example.test',
            'role' => 'pelanggan',
            'customer_id' => $customer->id,
        ]);
        $user->assignRole('pelanggan');

        $this->actingAs($this->admin)
            ->put(route('customers.update', $customer), [
                'name' => 'Customer Baru',
                'phone' => '082222222222',
                'email' => 'baru@example.test',
                'address' => 'Alamat Baru',
                'reward_points' => '900',
                'membership_tier' => 'Silver Member',
                'password' => '',
                'password_confirmation' => '',
                'is_active' => '0',
            ])
            ->assertRedirect(route('master.customer.index'));

        $this->assertSame('Customer Baru', $customer->fresh()->name);
        $this->assertSame('900', (string) $customer->fresh()->reward_points);
        $this->assertSame('baru@example.test', $user->fresh()->email);
        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_only_admin_can_create_update_or_delete_customer_accounts(): void
    {
        $customer = Customer::create([
            'name' => 'Pelanggan',
            'phone' => '083333333333',
        ]);

        $this->actingAs($this->kasir)
            ->get(route('customers.create'))
            ->assertForbidden();

        $this->actingAs($this->kasir)
            ->put(route('customers.update', $customer), [])
            ->assertForbidden();

        $this->actingAs($this->kasir)
            ->delete(route('customers.destroy', $customer))
            ->assertForbidden();

        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
    }

    public function test_customer_cannot_register_through_a_public_route(): void
    {
        $this->get('/register')->assertNotFound();
        $this->assertFalse(collect(\Route::getRoutes()->getRoutes())->contains(
            fn ($route) => str_contains($route->uri(), 'register')
        ));
    }

    public function test_admin_can_delete_customer_and_linked_login_account(): void
    {
        $customer = Customer::create([
            'name' => 'Pelanggan Hapus',
            'phone' => '084444444444',
        ]);
        $user = User::factory()->create([
            'name' => $customer->name,
            'role' => 'pelanggan',
            'customer_id' => $customer->id,
        ]);
        $user->assignRole('pelanggan');

        $this->actingAs($this->admin)
            ->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('master.customer.index'));

        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_customer_with_sales_history_cannot_be_deleted(): void
    {
        $customer = Customer::create([
            'name' => 'Pelanggan Bertransaksi',
            'phone' => '085555555555',
        ]);
        Penjualan::create([
            'transaction_number' => 'SALE-CUSTOMER-HISTORY',
            'user_id' => $this->admin->id,
            'customer_id' => $customer->id,
            'subtotal' => 10000,
            'total' => 10000,
            'amount_paid' => 10000,
        ]);

        $this->actingAs($this->admin)
            ->from(route('master.customer.index'))
            ->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('master.customer.index'))
            ->assertSessionHasErrors('customer');

        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
    }
}
