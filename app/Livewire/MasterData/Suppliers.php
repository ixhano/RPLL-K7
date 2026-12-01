<?php

namespace App\Livewire\MasterData;

use App\Domain\Support\AuditLogger;
use App\Models\Supplier;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Master Data — Supplier')]
class Suppliers extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public string $supplier_name = '';

    public string $contact_person = '';

    public string $phone = '';

    public string $address = '';

    public string $lead_time_days = '2';

    public bool $is_active = true;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->reset(['editingId', 'supplier_name', 'contact_person', 'phone', 'address']);
        $this->lead_time_days = '2';
        $this->is_active = true;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $supplier = Supplier::query()->findOrFail($id);

        $this->editingId = $supplier->supplier_id;
        $this->supplier_name = $supplier->supplier_name;
        $this->contact_person = $supplier->contact_person ?? '';
        $this->phone = $supplier->phone ?? '';
        $this->address = $supplier->address ?? '';
        $this->lead_time_days = (string) $supplier->lead_time_days;
        $this->is_active = $supplier->is_active;

        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'supplier_name' => ['required', 'string', 'max:120'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'lead_time_days' => ['required', 'integer', 'min:0', 'max:365'],
            'is_active' => ['boolean'],
        ]);

        foreach (['contact_person', 'phone', 'address'] as $nullable) {
            $data[$nullable] = $data[$nullable] ?: null;
        }

        if ($this->editingId) {
            $supplier = Supplier::query()->findOrFail($this->editingId);
            $old = $supplier->only(array_keys($data));
            $supplier->update($data);
            AuditLogger::log('UPDATE', 'Supplier', $supplier->supplier_id, $old, $data, 'Memperbarui supplier '.$supplier->supplier_name);
        } else {
            $supplier = Supplier::create($data);
            AuditLogger::log('CREATE', 'Supplier', $supplier->supplier_id, null, $data, 'Menambah supplier '.$supplier->supplier_name);
        }

        $this->showModal = false;
        session()->flash('status', 'Data supplier tersimpan.');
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

        $supplier = Supplier::query()->findOrFail($this->deletingId);

        if ($supplier->purchaseOrders()->exists()) {
            $supplier->update(['is_active' => false]);
            AuditLogger::log('DEACTIVATE', 'Supplier', $supplier->supplier_id, null, null,
                'Supplier dinonaktifkan karena memiliki riwayat PO');
            session()->flash('status', 'Supplier memiliki riwayat PO, jadi dinonaktifkan alih-alih dihapus.');
        } else {
            $supplier->supplyItems()->update(['supplier_id' => null]);
            $supplier->delete();
            AuditLogger::log('DELETE', 'Supplier', $supplier->supplier_id, null, null, 'Menghapus supplier '.$supplier->supplier_name);
            session()->flash('status', 'Supplier dihapus.');
        }

        $this->deletingId = null;
        $this->showDeleteModal = false;
    }

    public function render()
    {
        return view('livewire.master-data.suppliers', [
            'suppliers' => Supplier::query()
                ->withCount('supplyItems')
                ->when($this->search !== '', fn ($q) => $q->where('supplier_name', 'like', '%'.$this->search.'%'))
                ->orderBy('supplier_name')
                ->paginate(10),
        ]);
    }
}
