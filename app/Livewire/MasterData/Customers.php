<?php

namespace App\Livewire\MasterData;

use App\Domain\Support\AuditLogger;
use App\Models\Customer;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Master Data — Pelanggan')]
class Customers extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public bool $showDeleteModal = false;

    public string $customer_name = '';

    public string $phone = '';

    public string $address = '';

    public string $customer_type = 'RETAIL';

    public bool $is_active = true;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->reset(['editingId', 'customer_name', 'phone', 'address']);
        $this->customer_type = 'RETAIL';
        $this->is_active = true;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $customer = Customer::query()->findOrFail($id);

        $this->editingId = $customer->customer_id;
        $this->customer_name = $customer->customer_name;
        $this->phone = $customer->phone ?? '';
        $this->address = $customer->address ?? '';
        $this->customer_type = $customer->customer_type;
        $this->is_active = $customer->is_active;

        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'customer_type' => ['required', 'in:RETAIL,GROSIR,KANTOR'],
            'is_active' => ['boolean'],
        ]);

        $data['address'] = $data['address'] ?: null;
        $data['phone'] = $data['phone'] ?: null;

        if ($this->editingId) {
            $customer = Customer::query()->findOrFail($this->editingId);
            $old = $customer->only(array_keys($data));
            $customer->update($data);
            AuditLogger::log('UPDATE', 'Customer', $customer->customer_id, $old, $data, 'Memperbarui pelanggan '.$customer->customer_name);
        } else {
            $data['registered_date'] = now()->toDateString();
            $customer = Customer::create($data);
            AuditLogger::log('CREATE', 'Customer', $customer->customer_id, null, $data, 'Menambah pelanggan '.$customer->customer_name);
        }

        $this->showModal = false;
        session()->flash('status', 'Data pelanggan tersimpan.');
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

        $customer = Customer::query()->findOrFail($this->deletingId);

        if ($customer->salesOrders()->exists() || $customer->ledgerEntries()->exists()) {
            $customer->update(['is_active' => false]);
            AuditLogger::log('DEACTIVATE', 'Customer', $customer->customer_id, null, null,
                'Pelanggan dinonaktifkan karena memiliki riwayat transaksi');
            session()->flash('status', 'Pelanggan memiliki riwayat transaksi, jadi dinonaktifkan alih-alih dihapus.');
        } else {
            $customer->delete();
            AuditLogger::log('DELETE', 'Customer', $customer->customer_id, null, null, 'Menghapus pelanggan '.$customer->customer_name);
            session()->flash('status', 'Pelanggan dihapus.');
        }

        $this->deletingId = null;
        $this->showDeleteModal = false;
    }

    public function render()
    {
        return view('livewire.master-data.customers', [
            'customers' => Customer::query()
                ->withSum('ledgerEntries as total_delivered', 'qty_delivered')
                ->withSum('ledgerEntries as total_returned', 'qty_returned')
                ->when($this->search !== '', fn ($q) => $q->where(function ($sub) {
                    $sub->where('customer_name', 'like', '%'.$this->search.'%')
                        ->orWhere('phone', 'like', '%'.$this->search.'%');
                }))
                ->orderBy('customer_name')
                ->paginate(10),
        ]);
    }
}
