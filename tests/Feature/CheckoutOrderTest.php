<?php

namespace Tests\Feature;

use App\Domain\Sales\CheckoutOrder;
use App\Domain\Support\DomainException;
use App\Enums\EmployeeRole;
use App\Enums\JournalType;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\FinancialJournal;
use App\Models\Product;
use App\Models\SalesOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutOrderTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Employee
    {
        return Employee::factory()->create(['role' => EmployeeRole::ADMIN]);
    }

    private function product(float $price = 20000): Product
    {
        return Product::factory()->create(['unit_price' => $price, 'is_active' => true]);
    }

    public function test_it_creates_a_paid_order_with_snapshot_lines_and_income_journal(): void
    {
        $admin = $this->admin();
        $product = $this->product(20000);

        $order = app(CheckoutOrder::class)->handle(
            admin: $admin,
            type: OrderType::DIRECT,
            paymentMethod: PaymentMethod::CASH,
            quantities: [$product->product_id => 3],
            paidAmount: 100000,
        );

        $this->assertSame('PAID', $order->order_status->value);
        $this->assertSame('60000.00', (string) $order->total_amount);
        $this->assertSame(40000.0, $order->change());
        $this->assertCount(1, $order->lines);

        $journal = FinancialJournal::query()->where('sales_order_id', $order->order_id)->first();
        $this->assertNotNull($journal);
        $this->assertSame(JournalType::INCOME, $journal->journal_type);
        $this->assertSame('60000.00', (string) $journal->amount);
    }

    public function test_unit_price_is_snapshotted_when_master_price_changes(): void
    {
        $admin = $this->admin();
        $product = $this->product(20000);

        $order = app(CheckoutOrder::class)->handle(
            admin: $admin,
            type: OrderType::DIRECT,
            paymentMethod: PaymentMethod::CASH,
            quantities: [$product->product_id => 2],
            paidAmount: 40000,
        );

        $product->update(['unit_price' => 25000]);

        $this->assertSame('20000.00', (string) $order->lines()->first()->unit_price);
        $this->assertSame('40000.00', (string) $order->fresh()->total_amount);
    }

    public function test_delivery_order_requires_a_delivery_address(): void
    {
        $admin = $this->admin();
        $product = $this->product();

        $this->expectException(DomainException::class);

        app(CheckoutOrder::class)->handle(
            admin: $admin,
            type: OrderType::DELIVERY,
            paymentMethod: PaymentMethod::CASH,
            quantities: [$product->product_id => 1],
            paidAmount: 20000,
        );
    }

    public function test_cash_payment_below_total_is_rejected(): void
    {
        $admin = $this->admin();
        $product = $this->product(20000);

        $this->expectException(DomainException::class);

        app(CheckoutOrder::class)->handle(
            admin: $admin,
            type: OrderType::DIRECT,
            paymentMethod: PaymentMethod::CASH,
            quantities: [$product->product_id => 2],
            paidAmount: 10000,
        );
    }

    public function test_empty_cart_is_rejected(): void
    {
        $this->expectException(DomainException::class);

        app(CheckoutOrder::class)->handle(
            admin: $this->admin(),
            type: OrderType::DIRECT,
            paymentMethod: PaymentMethod::CASH,
            quantities: [],
            paidAmount: 0,
        );
    }

    public function test_delivery_order_stores_customer_and_address(): void
    {
        $admin = $this->admin();
        $product = $this->product();
        $customer = Customer::factory()->create();

        $order = app(CheckoutOrder::class)->handle(
            admin: $admin,
            type: OrderType::DELIVERY,
            paymentMethod: PaymentMethod::TRANSFER,
            quantities: [$product->product_id => 1],
            customerId: $customer->customer_id,
            deliveryAddress: 'Jl. Melati No. 14',
        );

        $this->assertSame('Jl. Melati No. 14', $order->delivery_address);
        $this->assertSame($customer->customer_id, $order->customer_id);
        $this->assertSame('20000.00', (string) $order->paid_amount);
    }

    public function test_invoice_numbers_are_sequential(): void
    {
        $admin = $this->admin();
        $product = $this->product();

        $checkout = app(CheckoutOrder::class);

        $first = $checkout->handle($admin, OrderType::DIRECT, PaymentMethod::CASH, [$product->product_id => 1], null, null, 20000);
        $second = $checkout->handle($admin, OrderType::DIRECT, PaymentMethod::CASH, [$product->product_id => 1], null, null, 20000);

        $this->assertNotSame($first->invoice_no, $second->invoice_no);
        $this->assertSame(2, SalesOrder::query()->count());
    }
}
