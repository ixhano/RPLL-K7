<?php

namespace Tests\Feature;

use App\Domain\Delivery\ConfirmDeliveryReport;
use App\Domain\Sales\CheckoutOrder;
use App\Domain\Support\DomainException;
use App\Enums\DeliveryStatus;
use App\Enums\EmployeeRole;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\DeliveryRoute;
use App\Models\Employee;
use App\Models\GallonLedgerEntry;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryLedgerTest extends TestCase
{
    use RefreshDatabase;

    private function scenario(?Customer $customer = null): array
    {
        $admin = Employee::factory()->create(['role' => EmployeeRole::ADMIN]);
        $driver = Employee::factory()->create(['role' => EmployeeRole::DRIVER]);
        $product = Product::factory()->create(['unit_price' => 20000, 'is_active' => true]);

        $order = app(CheckoutOrder::class)->handle(
            admin: $admin,
            type: OrderType::DELIVERY,
            paymentMethod: PaymentMethod::CASH,
            quantities: [$product->product_id => 5],
            customerId: $customer?->customer_id,
            deliveryAddress: 'Jl. Melati No. 14',
            paidAmount: 100000,
        );

        $route = DeliveryRoute::query()->create([
            'driver_employee_id' => $driver->employee_id,
            'route_date' => now()->toDateString(),
            'route_name' => 'Rute Uji',
            'route_status' => 'PLANNED',
        ]);

        $delivery = Delivery::query()->create([
            'route_id' => $route->route_id,
            'order_id' => $order->order_id,
            'sequence_no' => 1,
            'delivery_status' => DeliveryStatus::ASSIGNED,
            'assigned_at' => now(),
        ]);

        return [$admin, $delivery, $order];
    }

    public function test_successful_delivery_creates_exactly_one_ledger_entry(): void
    {
        $customer = Customer::factory()->create();
        [$admin, $delivery] = $this->scenario($customer);

        app(ConfirmDeliveryReport::class)->handle(
            delivery: $delivery,
            status: DeliveryStatus::DELIVERED,
            admin: $admin,
            qtyDelivered: 5,
            qtyReturned: 2,
        );

        $this->assertSame(1, GallonLedgerEntry::query()->count());

        $entry = GallonLedgerEntry::query()->first();
        $this->assertSame(5, $entry->qty_delivered);
        $this->assertSame(2, $entry->qty_returned);
        $this->assertSame(3, $entry->netChange());
        $this->assertSame(3, $customer->gallonBalance());
    }

    public function test_failed_delivery_does_not_create_a_ledger_entry(): void
    {
        $customer = Customer::factory()->create();
        [$admin, $delivery] = $this->scenario($customer);

        app(ConfirmDeliveryReport::class)->handle(
            delivery: $delivery,
            status: DeliveryStatus::FAILED,
            admin: $admin,
            qtyDelivered: 0,
            qtyReturned: 0,
        );

        $this->assertSame(0, GallonLedgerEntry::query()->count());
        $this->assertSame(0, $customer->gallonBalance());
    }

    public function test_second_ledger_entry_for_same_delivery_is_rejected(): void
    {
        $customer = Customer::factory()->create();
        [$admin, $delivery] = $this->scenario($customer);

        $service = app(ConfirmDeliveryReport::class);

        $service->handle($delivery, DeliveryStatus::DELIVERED, $admin, 5, 2);

        $this->expectException(DomainException::class);

        $service->handle($delivery->fresh(), DeliveryStatus::DELIVERED, $admin, 5, 2);
    }

    public function test_walk_in_order_without_customer_creates_no_ledger(): void
    {
        [$admin, $delivery] = $this->scenario(null);

        app(ConfirmDeliveryReport::class)->handle($delivery, DeliveryStatus::DELIVERED, $admin, 5, 0);

        $this->assertSame(0, GallonLedgerEntry::query()->count());
    }

    public function test_delivered_status_requires_actual_quantity(): void
    {
        [$admin, $delivery] = $this->scenario(Customer::factory()->create());

        $this->expectException(DomainException::class);

        app(ConfirmDeliveryReport::class)->handle($delivery, DeliveryStatus::DELIVERED, $admin, null, 0);
    }
}
