<?php

namespace Tests\Feature;

use App\Enums\EmployeeRole;
use App\Livewire\MasterData\Customers;
use App\Livewire\MasterData\Employees;
use App\Livewire\MasterData\Products;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\GallonLedgerEntry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MasterDataCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = Employee::factory()->create(['role' => EmployeeRole::ADMIN]);
        $this->actingAs(User::factory()->create(['employee_id' => $admin->employee_id]));
    }

    public function test_customer_can_be_created_updated_and_deleted(): void
    {
        Livewire::test(Customers::class)
            ->call('create')
            ->set('customer_name', 'Bu Sari')
            ->set('phone', '081234567890')
            ->set('address', 'Jl. Melati No. 14')
            ->call('save')
            ->assertHasNoErrors();

        $customer = Customer::query()->firstOrFail();
        $this->assertSame('Bu Sari', $customer->customer_name);

        Livewire::test(Customers::class)
            ->call('edit', $customer->customer_id)
            ->set('customer_name', 'Bu Sari Wijaya')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Bu Sari Wijaya', $customer->fresh()->customer_name);

        Livewire::test(Customers::class)
            ->call('confirmDelete', $customer->customer_id)
            ->call('delete');

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_customer_with_history_is_deactivated_instead_of_deleted(): void
    {
        $customer = Customer::factory()->create();

        GallonLedgerEntry::query()->create([
            'customer_id' => $customer->customer_id,
            'entry_date' => now()->toDateString(),
            'qty_delivered' => 3,
            'qty_returned' => 1,
            'recorded_by_employee_id' => auth()->user()->employee_id,
        ]);

        Livewire::test(Customers::class)
            ->call('confirmDelete', $customer->customer_id)
            ->call('delete');

        $this->assertDatabaseCount('customers', 1);
        $this->assertFalse($customer->fresh()->is_active);
    }

    public function test_customer_name_is_required(): void
    {
        Livewire::test(Customers::class)
            ->call('create')
            ->set('customer_name', '')
            ->call('save')
            ->assertHasErrors(['customer_name' => 'required']);
    }

    public function test_product_can_be_created_and_validated(): void
    {
        Livewire::test(Products::class)
            ->call('create')
            ->set('product_name', 'Galon Isi Ulang 19L')
            ->set('unit_price', '20000')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1, Product::query()->count());

        Livewire::test(Products::class)
            ->call('create')
            ->set('product_name', 'Produk Tanpa Harga')
            ->set('unit_price', 'abc')
            ->call('save')
            ->assertHasErrors(['unit_price']);
    }

    public function test_employee_admin_requires_login_account(): void
    {
        Livewire::test(Employees::class)
            ->call('create')
            ->set('employee_name', 'Admin Baru')
            ->set('role', 'ADMIN')
            ->call('save')
            ->assertHasErrors(['username', 'password']);
    }

    public function test_driver_can_be_created_without_account(): void
    {
        Livewire::test(Employees::class)
            ->call('create')
            ->set('employee_name', 'Dedi')
            ->set('role', 'DRIVER')
            ->call('save')
            ->assertHasNoErrors();

        $driver = Employee::query()->where('employee_name', 'Dedi')->firstOrFail();
        $this->assertTrue($driver->isDriver());
        $this->assertNull($driver->user);
    }
}
