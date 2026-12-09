<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $customers = Customer::query()
            ->with('user')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')
                        ->orWhere('member_code', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->where('email', 'like', '%'.$search.'%'));
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('master.customer.index', compact('customers', 'search'));
    }

    public function create(): View
    {
        return view('master.customer.form', [
            'customer' => new Customer,
            'user' => null,
            'isEditing' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules(null, null));

        DB::transaction(function () use ($validated, $request): void {
            $customer = Customer::create([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'address' => $validated['address'] ?? null,
                'reward_points' => $validated['reward_points'],
                'membership_tier' => $validated['membership_tier'],
            ]);

            $user = User::create([
                'name' => $validated['name'],
                'username' => $this->usernameFor($validated['email']),
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'pelanggan',
                'customer_id' => $customer->id,
                'is_active' => $request->boolean('is_active'),
            ]);
            $user->assignRole('pelanggan');
        });

        return redirect()->route('master.customer.index')->with('status', 'Akun pelanggan berhasil dibuat.');
    }

    public function edit(Customer $customer): View
    {
        $customer->load('user');

        return view('master.customer.form', [
            'customer' => $customer,
            'user' => $customer->user,
            'isEditing' => true,
        ]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $customer->load('user');
        $user = $customer->user;
        $validated = $request->validate($this->rules($customer, $user));

        DB::transaction(function () use ($customer, $user, $validated, $request): void {
            $customer->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'address' => $validated['address'] ?? null,
                'reward_points' => $validated['reward_points'],
                'membership_tier' => $validated['membership_tier'],
            ]);

            $attributes = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => 'pelanggan',
                'is_active' => $request->boolean('is_active'),
            ];

            if (filled($validated['password'] ?? null)) {
                $attributes['password'] = Hash::make($validated['password']);
            }

            if ($user) {
                $user->update($attributes);
                $user->syncRoles(['pelanggan']);
            } else {
                $user = User::create($attributes + [
                    'username' => $this->usernameFor($validated['email']),
                    'password' => Hash::make($validated['password']),
                    'customer_id' => $customer->id,
                ]);
                $user->assignRole('pelanggan');
            }
        });

        return redirect()->route('master.customer.index')->with('status', 'Data pelanggan berhasil diperbarui.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->sales()->exists()) {
            throw ValidationException::withMessages([
                'customer' => 'Pelanggan tidak dapat dihapus karena memiliki riwayat transaksi.',
            ]);
        }

        DB::transaction(function () use ($customer): void {
            $customer->user?->delete();
            $customer->delete();
        });

        return redirect()->route('master.customer.index')->with('status', 'Pelanggan berhasil dihapus.');
    }

    private function rules(?Customer $customer, ?User $user): array
    {
        $passwordRules = $user
            ? ['nullable', 'string', 'min:8', 'confirmed']
            : ['required', 'string', 'min:8', 'confirmed'];

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'string',
                'max:30',
                'regex:/^[0-9+().\\-\\s]+$/',
                Rule::unique('customers', 'phone')->ignore($customer?->id),
            ],
            'address' => ['nullable', 'string', 'max:2000'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => $passwordRules,
            'reward_points' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'membership_tier' => ['required', 'string', 'max:50'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    private function usernameFor(string $email): string
    {
        $base = preg_replace('/[^A-Za-z0-9._-]/', '', Str::before($email, '@')) ?: 'customer';
        $username = $base;
        $suffix = 1;

        while (User::where('username', $username)->exists()) {
            $username = $base.'-'.$suffix;
            $suffix++;
        }

        return $username;
    }
}
