<?php

namespace App\Livewire\MasterData;

use App\Domain\Support\AuditLogger;
use App\Models\Supplier;
use App\Models\SupplyItem;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Master Data — Barang Operasional')]
class SupplyItems extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public ?int $supplier_id = null;

    public string $item_name = '';

    public string $item_category = 'TUTUP';

    public string $pack_size = '1';

    public string $stock_qty = '0';

    public string $reorder_point = '0';

    public string $service_life_days = '';

    public string $unit_cost = '0';

    public bool $is_active = true;

    public function baseUnitLabel(): string
    {
        return match ($this->item_category) {
            'TUTUP' => 'tutup',
            'FILTER' => 'filter',
            'GALON' => 'galon',
            'SEGEL' => 'segel',
            default => 'unit',
        };
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->reset(['editingId', 'supplier_id', 'item_name', 'service_life_days']);
        $this->item_category = 'TUTUP';
        $this->pack_size = '1';
        $this->stock_qty = '0';
        $this->reorder_point = '0';
        $this->unit_cost = '0';
        $this->is_active = true;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $item = SupplyItem::query()->findOrFail($id);

        $this->editingId = $item->item_id;
        $this->supplier_id = $item->supplier_id;
        $this->item_name = $item->item_name;
        $this->item_category = $item->item_category;
        $this->pack_size = (string) $item->pack_size;
        $this->stock_qty = (string) $item->stock_qty;
        $this->reorder_point = (string) $item->reorder_point;
        $this->service_life_days = (string) ($item->service_life_days ?? '');
        $this->unit_cost = (string) (float) $item->unit_cost;
        $this->is_active = $item->is_active;

        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,supplier_id'],
            'item_name' => ['required', 'string', 'max:120'],
            'item_category' => ['required', 'in:TUTUP,FILTER,GALON,SEGEL,LAINNYA'],
            'pack_size' => ['required', 'integer', 'min:1'],
            'stock_qty' => ['required', 'integer', 'min:0'],
            'reorder_point' => ['required', 'integer', 'min:0'],
            'service_life_days' => ['nullable', 'integer', 'min:0'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        $data['service_life_days'] = $data['service_life_days'] !== '' && $data['service_life_days'] !== null
            ? (int) $data['service_life_days']
            : null;

        if ($this->editingId) {
            $item = SupplyItem::query()->findOrFail($this->editingId);
            $old = $item->only(['item_name', 'item_category', 'pack_size', 'stock_qty', 'reorder_point', 'unit_cost']);
            $item->update($data);
            AuditLogger::log('UPDATE', 'SupplyItem', $item->item_id, $old, $data, 'Memperbarui barang '.$item->item_name);
        } else {
            $item = SupplyItem::create($data);
            AuditLogger::log('CREATE', 'SupplyItem', $item->item_id, null, $data, 'Menambah barang '.$item->item_name);
        }

        $this->showModal = false;
        session()->flash('status', 'Data barang operasional tersimpan.');
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if (! $this->deletingId) {
            return;
        }

        $item = SupplyItem::query()->findOrFail($this->deletingId);

        if ($item->poLines()->exists() || $item->defectReports()->exists()) {
            $item->update(['is_active' => false]);
            AuditLogger::log('DEACTIVATE', 'SupplyItem', $item->item_id, null, null,
                'Barang dinonaktifkan karena memiliki riwayat PO/kerusakan');
            session()->flash('status', 'Barang memiliki riwayat, jadi dinonaktifkan alih-alih dihapus.');
        } else {
            $item->delete();
            AuditLogger::log('DELETE', 'SupplyItem', $item->item_id, null, null, 'Menghapus barang '.$item->item_name);
            session()->flash('status', 'Barang dihapus.');
        }

        $this->deletingId = null;
        $this->showDeleteModal = false;
    }

    public function render()
    {
        return view('livewire.master-data.supply-items', [
            'items' => SupplyItem::query()
                ->with('supplier')
                ->when($this->search !== '', fn ($q) => $q->where('item_name', 'like', '%'.$this->search.'%'))
                ->orderBy('item_name')
                ->paginate(10),
            'suppliers' => Supplier::query()->active()->orderBy('supplier_name')->get(),
        ]);
    }
}
