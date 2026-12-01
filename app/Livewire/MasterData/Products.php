<?php

namespace App\Livewire\MasterData;

use App\Domain\Support\AuditLogger;
use App\Models\Product;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Master Data — Produk')]
class Products extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public string $product_name = '';

    public string $unit = 'galon';

    public string $unit_price = '0';

    public bool $is_active = true;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->reset(['editingId', 'product_name']);
        $this->unit = 'galon';
        $this->unit_price = '0';
        $this->is_active = true;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $product = Product::query()->findOrFail($id);

        $this->editingId = $product->product_id;
        $this->product_name = $product->product_name;
        $this->unit = $product->unit;
        $this->unit_price = (string) (float) $product->unit_price;
        $this->is_active = $product->is_active;

        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'product_name' => ['required', 'string', 'max:120'],
            'unit' => ['required', 'string', 'max:30'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        if ($this->editingId) {
            $product = Product::query()->findOrFail($this->editingId);
            $old = $product->only(['product_name', 'unit', 'unit_price', 'is_active']);
            $product->update($data);
            AuditLogger::log('UPDATE', 'Product', $product->product_id, $old, $data, 'Memperbarui produk '.$product->product_name);
        } else {
            $product = Product::create($data);
            AuditLogger::log('CREATE', 'Product', $product->product_id, null, $data, 'Menambah produk '.$product->product_name);
        }

        $this->showModal = false;
        session()->flash('status', 'Data produk tersimpan.');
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

        $product = Product::query()->findOrFail($this->deletingId);

        if ($product->orderLines()->exists()) {
            $product->update(['is_active' => false]);
            AuditLogger::log('DEACTIVATE', 'Product', $product->product_id, null, null,
                'Produk dinonaktifkan karena sudah dipakai pada nota');
            session()->flash('status', 'Produk sudah dipakai pada nota, jadi dinonaktifkan alih-alih dihapus.');
        } else {
            $product->delete();
            AuditLogger::log('DELETE', 'Product', $product->product_id, null, null, 'Menghapus produk '.$product->product_name);
            session()->flash('status', 'Produk dihapus.');
        }

        $this->deletingId = null;
        $this->showDeleteModal = false;
    }

    public function render()
    {
        return view('livewire.master-data.products', [
            'products' => Product::query()
                ->when($this->search !== '', fn ($q) => $q->where('product_name', 'like', '%'.$this->search.'%'))
                ->orderBy('product_id')
                ->paginate(10),
        ]);
    }
}
