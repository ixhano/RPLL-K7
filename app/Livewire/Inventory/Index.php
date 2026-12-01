<?php

namespace App\Livewire\Inventory;

use App\Domain\Inventory\ReceivePurchaseOrder;
use App\Domain\Procurement\GenerateRestockRecommendations;
use App\Domain\Support\AuditLogger;
use App\Domain\Support\DomainException;
use App\Enums\PurchaseOrderStatus;
use App\Enums\RestockStatus;
use App\Models\PoLine;
use App\Models\PurchaseOrder;
use App\Models\RestockRecommendation;
use App\Models\Supplier;
use App\Models\SupplyItem;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Persediaan & Restock')]
class Index extends Component
{
    public string $tab = 'stock';

    // Create PO
    public bool $showPoModal = false;

    public ?int $poSupplierId = null;

    public string $poExpectedDate = '';

    public string $poNotes = '';

    /** @var array<int, array{qty: string, price: string}> */
    public array $poLines = [];

    // Receive PO
    public bool $showReceiveModal = false;

    public ?int $receivePoId = null;

    /** @var array<int, string> */
    public array $receiveQuantities = [];

    public function mount(): void
    {
        $this->poExpectedDate = now()->addDays(3)->toDateString();
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
    }

    public function generateRecommendations(GenerateRestockRecommendations $generate): void
    {
        $result = $generate->handle();

        session()->flash('status', $result->count().' rekomendasi restock baseline dibuat.');
    }

    public function approveRecommendation(int $id): void
    {
        $rec = RestockRecommendation::query()->findOrFail($id);
        $rec->update(['recommendation_status' => RestockStatus::APPROVED]);

        AuditLogger::log('APPROVE_RESTOCK', 'RestockRecommendation', $rec->recommendation_id,
            description: 'Menyetujui rekomendasi restock #'.$rec->recommendation_id);

        session()->flash('status', 'Rekomendasi disetujui. Lanjutkan dengan membuat PO.');
    }

    public function rejectRecommendation(int $id): void
    {
        $rec = RestockRecommendation::query()->findOrFail($id);
        $rec->update(['recommendation_status' => RestockStatus::REJECTED]);

        session()->flash('status', 'Rekomendasi ditolak.');
    }

    public function openPoModal(): void
    {
        $this->reset(['poSupplierId', 'poNotes', 'poLines']);
        $this->poExpectedDate = now()->addDays(3)->toDateString();

        foreach (SupplyItem::query()->active()->orderBy('item_name')->get() as $item) {
            $this->poLines[$item->item_id] = [
                'qty' => '0',
                'price' => (string) (int) $item->unit_cost,
            ];
        }

        $this->resetValidation();
        $this->showPoModal = true;
    }

    public function createPo(): void
    {
        $this->validate([
            'poSupplierId' => ['required', 'integer', 'exists:suppliers,supplier_id'],
            'poExpectedDate' => ['nullable', 'date'],
            'poNotes' => ['nullable', 'string', 'max:1000'],
        ]);

        $lines = collect($this->poLines)
            ->filter(fn ($line) => (int) ($line['qty'] ?? 0) > 0)
            ->map(fn ($line, $itemId) => [
                'item_id' => (int) $itemId,
                'qty' => (int) $line['qty'],
                'price' => (float) ($line['price'] ?? 0),
            ]);

        if ($lines->isEmpty()) {
            $this->addError('poLines', 'Isi minimal satu barang dengan jumlah kemasan lebih dari nol.');

            return;
        }

        try {
            $po = DB::transaction(function () use ($lines) {
                $total = 0.0;

                $po = PurchaseOrder::create([
                    'po_no' => PurchaseOrder::nextPoNo(),
                    'supplier_id' => $this->poSupplierId,
                    'created_by_employee_id' => auth()->user()->employee_id,
                    'po_date' => now()->toDateString(),
                    'expected_date' => $this->poExpectedDate ?: null,
                    'po_status' => PurchaseOrderStatus::ISSUED,
                    'total_amount' => 0,
                    'notes' => $this->poNotes ?: null,
                ]);

                foreach ($lines as $line) {
                    $item = SupplyItem::query()->findOrFail($line['item_id']);
                    $lineTotal = $line['qty'] * $line['price'];
                    $total += $lineTotal;

                    PoLine::create([
                        'po_id' => $po->po_id,
                        'item_id' => $item->item_id,
                        'qty_ordered' => $line['qty'],
                        'pack_size_snapshot' => $item->pack_size,
                        'pack_price' => $line['price'],
                        'qty_received' => 0,
                    ]);
                }

                $po->update(['total_amount' => $total]);

                AuditLogger::log('CREATE_PO', 'PurchaseOrder', $po->po_id,
                    new: ['total' => $total], description: 'Membuat PO '.$po->po_no);

                return $po;
            });
        } catch (DomainException $e) {
            $this->addError('poLines', $e->getMessage());

            return;
        }

        $this->showPoModal = false;
        $this->tab = 'po';
        session()->flash('status', 'Purchase Order '.$po->po_no.' dibuat. Pengeluaran dicatat saat barang diterima.');
    }

    public function openReceive(int $poId): void
    {
        $po = PurchaseOrder::query()->with('lines')->findOrFail($poId);

        $this->receivePoId = $po->po_id;
        $this->receiveQuantities = [];

        foreach ($po->lines as $line) {
            $remaining = $line->qty_ordered - $line->qty_received;
            $this->receiveQuantities[$line->id] = (string) max(0, $remaining);
        }

        $this->resetValidation();
        $this->showReceiveModal = true;
    }

    public function receivePo(ReceivePurchaseOrder $receive): void
    {
        $po = PurchaseOrder::query()->findOrFail($this->receivePoId);

        try {
            $receive->handle(
                purchaseOrder: $po,
                receivedQuantities: array_map(fn ($qty) => (int) $qty, $this->receiveQuantities),
                admin: auth()->user()->employee,
            );
        } catch (DomainException $e) {
            $this->addError('receiveQuantities', $e->getMessage());

            return;
        }

        $this->showReceiveModal = false;
        session()->flash('status', 'Penerimaan barang tersimpan, stok bertambah, dan jurnal pengeluaran dibuat.');
    }

    public function render()
    {
        return view('livewire.inventory.index', [
            'items' => SupplyItem::query()->with('supplier')->orderBy('item_name')->get(),
            'recommendations' => RestockRecommendation::query()
                ->with(['item', 'purchaseOrder'])
                ->orderByDesc('recommendation_id')
                ->limit(20)
                ->get(),
            'purchaseOrders' => PurchaseOrder::query()
                ->with(['supplier', 'lines.item'])
                ->orderByDesc('po_id')
                ->limit(20)
                ->get(),
            'suppliers' => Supplier::query()->active()->orderBy('supplier_name')->get(),
            'criticalCount' => SupplyItem::query()->active()->belowReorderPoint()->count(),
        ]);
    }
}
