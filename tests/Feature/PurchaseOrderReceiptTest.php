<?php

namespace Tests\Feature;

use App\Domain\Inventory\ReceivePurchaseOrder;
use App\Domain\Support\DomainException;
use App\Enums\EmployeeRole;
use App\Enums\JournalType;
use App\Enums\PurchaseOrderStatus;
use App\Models\Employee;
use App\Models\FinancialJournal;
use App\Models\PoLine;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplyItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderReceiptTest extends TestCase
{
    use RefreshDatabase;

    private function makePo(int $qtyOrdered = 2, int $packSize = 500): array
    {
        $admin = Employee::factory()->create(['role' => EmployeeRole::ADMIN]);
        $supplier = Supplier::factory()->create();

        $item = SupplyItem::query()->create([
            'supplier_id' => $supplier->supplier_id,
            'item_name' => 'Tutup Galon',
            'item_category' => 'TUTUP',
            'pack_size' => $packSize,
            'stock_qty' => 0,
            'reorder_point' => 100,
            'unit_cost' => 250,
            'is_active' => true,
        ]);

        $po = PurchaseOrder::query()->create([
            'po_no' => PurchaseOrder::nextPoNo(),
            'supplier_id' => $supplier->supplier_id,
            'created_by_employee_id' => $admin->employee_id,
            'po_date' => now()->toDateString(),
            'po_status' => PurchaseOrderStatus::ISSUED,
            'total_amount' => $qtyOrdered * 250 * $packSize,
        ]);

        $line = PoLine::query()->create([
            'po_id' => $po->po_id,
            'item_id' => $item->item_id,
            'qty_ordered' => $qtyOrdered,
            'pack_size_snapshot' => $packSize,
            'pack_price' => 250,
            'qty_received' => 0,
        ]);

        return [$admin, $po, $line, $item];
    }

    public function test_receiving_goods_increases_stock_by_pack_size_and_posts_expense(): void
    {
        [$admin, $po, $line, $item] = $this->makePo(2, 500);

        app(ReceivePurchaseOrder::class)->handle($po, [$line->id => 2], $admin);

        $this->assertSame(1000, $item->fresh()->stock_qty);
        $this->assertSame(PurchaseOrderStatus::RECEIVED, $po->fresh()->po_status);

        $journal = FinancialJournal::query()->where('purchase_order_id', $po->po_id)->first();
        $this->assertNotNull($journal);
        $this->assertSame(JournalType::EXPENSE, $journal->journal_type);
        $this->assertSame('500.00', (string) $journal->amount);
    }

    public function test_partial_receipt_keeps_po_open(): void
    {
        [$admin, $po, $line, $item] = $this->makePo(4, 100);

        app(ReceivePurchaseOrder::class)->handle($po, [$line->id => 1], $admin);

        $this->assertSame(100, $item->fresh()->stock_qty);
        $this->assertSame(PurchaseOrderStatus::PARTIALLY_RECEIVED, $po->fresh()->po_status);
    }

    public function test_receiving_more_than_ordered_is_rejected(): void
    {
        [$admin, $po, $line] = $this->makePo(2, 10);

        $this->expectException(DomainException::class);

        app(ReceivePurchaseOrder::class)->handle($po, [$line->id => 5], $admin);
    }

    public function test_expense_journal_is_not_duplicated_when_receiving_twice(): void
    {
        [$admin, $po, $line] = $this->makePo(2, 10);
        $service = app(ReceivePurchaseOrder::class);

        $service->handle($po, [$line->id => 1], $admin);
        $service->handle($po->fresh(), [$line->id => 1], $admin);

        $this->assertSame(1, FinancialJournal::query()->where('purchase_order_id', $po->po_id)->count());
    }
}
