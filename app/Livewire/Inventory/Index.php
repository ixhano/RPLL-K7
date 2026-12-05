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

    public ?int $sourceRecommendationId = null;

    public string $supplierMessage = '';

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

    public function updatedPoSupplierId(): void
    {
        $previousLines = $this->poLines;
        $this->poLines = [];
        $this->resetValidation('poLines');

        foreach ($this->supplierItems()->get() as $item) {
            $previous = $previousLines[$item->item_id] ?? [];
            $this->poLines[$item->item_id] = [
                'qty' => (string) ($previous['qty'] ?? '0'),
                'price' => (string) ($previous['price'] ?? $this->defaultPackPrice($item)),
            ];
        }

        if ($this->sourceRecommendationId) {
            $recommendation = RestockRecommendation::query()->with('item')->find($this->sourceRecommendationId);
            $this->supplierMessage = $recommendation && (int) $recommendation->item?->supplier_id === (int) $this->poSupplierId
                ? $this->makeSupplierMessage($recommendation, (int) ($this->poLines[$recommendation->item_id]['qty'] ?? 0))
                : '';
        }
    }

    public function updatedPoLines(): void
    {
        if (! $this->sourceRecommendationId) {
            return;
        }

        $recommendation = RestockRecommendation::query()->with('item')->find($this->sourceRecommendationId);
        if ($recommendation) {
            $qty = (int) ($this->poLines[$recommendation->item_id]['qty'] ?? 0);
            $this->supplierMessage = $this->makeSupplierMessage($recommendation, $qty);
        }
    }

    public function generateRecommendations(GenerateRestockRecommendations $generate): void
    {
        $result = $generate->handle();

        session()->flash('status', $result->isEmpty()
            ? 'Tidak ada barang yang perlu dipesan. Rekomendasi pending yang sudah tidak relevan telah dibersihkan.'
            : $result->count().' rekomendasi restock diperbarui atau dibuat. Klik hitung lagi akan memperbarui hasil, bukan menambah duplikat.');
    }

    public function approveRecommendation(int $id): void
    {
        $rec = RestockRecommendation::query()->with('item.supplier')->findOrFail($id);

        if ($rec->recommendation_status !== RestockStatus::PENDING) {
            session()->flash('status', 'Rekomendasi ini sudah diproses.');

            return;
        }

        if (! $rec->item?->supplier_id || ! $rec->item->supplier?->is_active) {
            $this->addError('poSupplierId', 'Barang ini belum memiliki supplier. Tetapkan supplier pada Master Data terlebih dahulu.');
            $this->tab = 'restock';

            return;
        }

        $this->openPoModal($rec);
    }

    public function rejectRecommendation(int $id): void
    {
        $rec = RestockRecommendation::query()->findOrFail($id);

        if ($rec->recommendation_status !== RestockStatus::PENDING) {
            session()->flash('status', 'Rekomendasi ini sudah diproses.');

            return;
        }

        $rec->update(['recommendation_status' => RestockStatus::REJECTED]);

        session()->flash('status', 'Rekomendasi ditolak.');
    }

    public function openPoModal(?RestockRecommendation $recommendation = null): void
    {
        $this->reset(['poSupplierId', 'poNotes', 'poLines', 'sourceRecommendationId', 'supplierMessage']);
        $this->poExpectedDate = now()->addDays(3)->toDateString();

        if ($recommendation) {
            $recommendation->loadMissing('item.supplier');
            $this->sourceRecommendationId = $recommendation->recommendation_id;
            $this->poSupplierId = $recommendation->item->supplier_id;
            foreach ($this->supplierItems()->get() as $item) {
                $this->poLines[$item->item_id] = ['qty' => '0', 'price' => $this->defaultPackPrice($item)];
            }
            $this->poLines[$recommendation->item_id] = [
                'qty' => (string) max(1, (int) ceil((float) $recommendation->recommended_packs)),
                'price' => $this->defaultPackPrice($recommendation->item),
            ];
            $this->supplierMessage = $this->makeSupplierMessage($recommendation);
        } else {
            foreach (SupplyItem::query()->active()->orderBy('item_name')->get() as $item) {
                $this->poLines[$item->item_id] = ['qty' => '0', 'price' => $this->defaultPackPrice($item)];
            }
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

        if (! Supplier::query()->active()->whereKey($this->poSupplierId)->exists()) {
            $this->addError('poSupplierId', 'Pilih supplier yang masih aktif.');

            return;
        }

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

        $allowedIds = $this->supplierItems()->whereIn('item_id', $lines->pluck('item_id'))->pluck('item_id')->all();
        if (count($allowedIds) !== $lines->count()) {
            $this->addError('poLines', 'Rincian PO hanya boleh berisi barang aktif yang dipasok supplier terpilih.');

            return;
        }

        if ($this->sourceRecommendationId) {
            $recommendation = RestockRecommendation::query()->with('item')->findOrFail($this->sourceRecommendationId);
            if ($recommendation->recommendation_status !== RestockStatus::PENDING) {
                $this->addError('poLines', 'Rekomendasi ini sudah digunakan atau ditolak.');

                return;
            }

            if ((int) $recommendation->item?->supplier_id !== (int) $this->poSupplierId) {
                $this->addError('poLines', 'Supplier PO harus sama dengan supplier barang pada rekomendasi.');

                return;
            }

            if (! $lines->contains('item_id', (int) $recommendation->item_id)) {
                $this->addError('poLines', 'PO dari rekomendasi harus memuat barang yang direkomendasikan.');

                return;
            }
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

                if ($this->sourceRecommendationId) {
                    $recommendation = RestockRecommendation::query()->lockForUpdate()->findOrFail($this->sourceRecommendationId);
                    if ($recommendation->recommendation_status !== RestockStatus::PENDING) {
                        throw new DomainException('Rekomendasi sudah diproses dan tidak dapat digunakan kembali.');
                    }

                    $recommendation->update([
                        'recommendation_status' => RestockStatus::ORDERED,
                        'purchase_order_id' => $po->po_id,
                    ]);
                    AuditLogger::log('ORDER_RESTOCK', 'RestockRecommendation', $recommendation->recommendation_id,
                        new: ['purchase_order_id' => $po->po_id], description: 'Rekomendasi disiapkan menjadi '.$po->po_no);
                }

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

    private function supplierItems(): \Illuminate\Database\Eloquent\Builder
    {
        return SupplyItem::query()->active()->where('supplier_id', $this->poSupplierId)->orderBy('item_name');
    }

    private function defaultPackPrice(SupplyItem $item): string
    {
        return number_format((float) $item->unit_cost * max(1, (int) $item->pack_size), 2, '.', '');
    }

    private function makeSupplierMessage(RestockRecommendation $recommendation, ?int $packs = null): string
    {
        $item = $recommendation->item;
        $packs ??= max(1, (int) ceil((float) $recommendation->recommended_packs));

        if ($packs <= 0) {
            return '';
        }

        $supplierName = $item->supplier?->supplier_name ?? 'supplier';

        return "Halo {$supplierName}, kami ingin memesan {$item->item_name} sebanyak {$packs} kemasan. Mohon konfirmasi ketersediaan dan estimasi pengiriman. Terima kasih.";
    }

    public function supplierWhatsappUrl(): ?string
    {
        $phone = Supplier::query()->whereKey($this->poSupplierId)->value('phone');
        if (! $phone || ! $this->supplierMessage) return null;
        $digits = preg_replace('/\\D+/', '', $phone);
        if (str_starts_with($digits, '0')) $digits = '62'.substr($digits, 1);

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($this->supplierMessage);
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
                ->latestPendingPerItem()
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
            'poItems' => $this->poSupplierId ? $this->supplierItems()->get() : collect(),
            'criticalCount' => SupplyItem::query()->active()->belowReorderPoint()->count(),
        ]);
    }
}
