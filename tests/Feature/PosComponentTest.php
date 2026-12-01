<?php

namespace Tests\Feature;

use App\Enums\EmployeeRole;
use App\Enums\PaymentMethod;
use App\Livewire\Pos\Index;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PosComponentTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): void
    {
        $admin = Employee::factory()->create(['role' => EmployeeRole::ADMIN]);
        $this->actingAs(User::factory()->create(['employee_id' => $admin->employee_id]));
    }

    public function test_cart_stepper_and_total_are_computed(): void
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create(['unit_price' => 20000, 'is_active' => true]);

        Livewire::test(Index::class)
            ->call('increment', $product->product_id)
            ->call('increment', $product->product_id)
            ->assertSet("quantities.{$product->product_id}", 2)
            ->assertViewHas('total', 40000.0)
            ->call('decrement', $product->product_id)
            ->assertSet("quantities.{$product->product_id}", 1);
    }

    public function test_decrement_never_goes_below_zero(): void
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create(['is_active' => true]);

        Livewire::test(Index::class)
            ->call('decrement', $product->product_id)
            ->assertSet("quantities.{$product->product_id}", 0);
    }

    public function test_checkout_creates_order_and_redirects_to_receipt(): void
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create(['unit_price' => 20000, 'is_active' => true]);

        Livewire::test(Index::class)
            ->call('increment', $product->product_id)
            ->set('paymentMethod', PaymentMethod::CASH->value)
            ->set('paidAmount', '20000')
            ->call('checkout')
            ->assertHasNoErrors()
            ->assertRedirect();

        $this->assertSame(1, SalesOrder::query()->count());
    }

    public function test_delivery_checkout_requires_address(): void
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create(['unit_price' => 5000, 'is_active' => true]);
        $customer = Customer::factory()->create();

        Livewire::test(Index::class)
            ->call('increment', $product->product_id)
            ->call('setOrderType', 'DELIVERY')
            ->set('customerId', $customer->customer_id)
            ->set('deliveryAddress', '')
            ->call('openCheckout')
            ->assertHasErrors(['deliveryAddress']);
    }

    public function test_walk_in_order_type_locks_customer_selection(): void
    {
        $this->actingAsAdmin();
        Product::factory()->create(['unit_price' => 5000, 'is_active' => true]);
        $customer = Customer::factory()->create();

        Livewire::test(Index::class)
            ->call('setOrderType', 'DELIVERY')
            ->set('customerId', $customer->customer_id)
            ->assertSet('customerId', $customer->customer_id)
            ->call('setOrderType', 'DIRECT')
            ->assertSet('customerId', null)
            ->assertSet('deliveryAddress', '');
    }

    public function test_delivery_order_type_requires_registered_customer(): void
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create(['unit_price' => 5000, 'is_active' => true]);

        Livewire::test(Index::class)
            ->call('increment', $product->product_id)
            ->call('setOrderType', 'DELIVERY')
            ->set('customerId', null)
            ->set('deliveryAddress', 'Jl. Melati No. 14')
            ->call('openCheckout')
            ->assertHasErrors(['customerId']);
    }

    public function test_walk_in_checkout_ignores_customer_id(): void
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create(['unit_price' => 5000, 'is_active' => true]);
        $customer = Customer::factory()->create();

        Livewire::test(Index::class)
            ->call('increment', $product->product_id)
            ->set('customerId', $customer->customer_id)
            ->call('setOrderType', 'DIRECT')
            ->set('paidAmount', '5000')
            ->call('checkout')
            ->assertHasNoErrors();

        $order = SalesOrder::query()->firstOrFail();
        $this->assertNull($order->customer_id);
    }
}
