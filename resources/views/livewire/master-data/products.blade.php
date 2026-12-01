<div class="space-y-4">
    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="card">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-hairline px-5 py-3.5">
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                    <x-icon name="search" class="size-4" />
                </span>
                <input type="text" wire:model.live.debounce.300ms="search" class="field w-72 pl-9"
                    placeholder="Cari nama produk…">
            </div>
            <button type="button" wire:click="create" class="btn-primary">
                <x-icon name="plus" class="size-4" />
                Tambah Produk
            </button>
        </div>

        @if ($products->isEmpty())
            <x-empty-state title="Belum ada produk" description="Produk penjualan utama adalah air galon isi ulang." icon="cube" />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Satuan</th>
                            <th class="text-right">Harga Satuan</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td class="font-semibold text-slate-800">{{ $product->product_name }}</td>
                                <td class="text-[12px]">{{ $product->unit }}</td>
                                <td class="text-right font-semibold">{{ rupiah($product->unit_price) }}</td>
                                <td>
                                    <x-badge :tone="$product->is_active ? 'success' : 'neutral'">
                                        {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-badge>
                                </td>
                                <td class="text-right">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" wire:click="edit({{ $product->product_id }})"
                                            class="btn-ghost btn-sm">Ubah</button>
                                        <button type="button" wire:click="confirmDelete({{ $product->product_id }})"
                                            class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-hairline px-5 py-3">{{ $products->links() }}</div>
        @endif
    </div>

    <x-modal name="showModal" :title="$editingId ? 'Ubah Produk' : 'Tambah Produk'">
        <div class="space-y-4">
            <div>
                <label class="field-label">Nama Produk</label>
                <input type="text" wire:model="product_name" class="field" placeholder="Galon Isi Ulang 19L">
                @error('product_name') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label">Satuan</label>
                    <input type="text" wire:model="unit" class="field" placeholder="galon">
                    @error('unit') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label">Harga Satuan</label>
                    <input type="number" min="0" step="500" wire:model="unit_price" class="field">
                    @error('unit_price') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <label class="flex items-center gap-2 text-[13px] text-slate-600">
                <input type="checkbox" wire:model="is_active" class="size-4 rounded border-slate-300 text-brand-600">
                Produk aktif dan dapat dijual
            </label>

            <p class="rounded-lg bg-slate-50 px-3 py-2 text-[12px] text-slate-500">
                Mengubah harga tidak mengubah nota lama karena harga disimpan sebagai snapshot pada baris nota.
            </p>
        </div>

        <x-slot:footer>
            <button type="button" class="btn-secondary" wire:click="$set('showModal', false)">Batal</button>
            <button type="button" class="btn-primary" wire:click="save">Simpan</button>
        </x-slot:footer>
    </x-modal>

    <x-modal name="showDeleteModal" title="Hapus Produk?">
        <p class="text-sm text-slate-600">
            Produk yang sudah dipakai pada nota akan dinonaktifkan agar histori transaksi tetap utuh.
        </p>
        <x-slot:footer>
            <button type="button" class="btn-secondary" wire:click="$set('showDeleteModal', false)">Batal</button>
            <button type="button" class="btn-danger" wire:click="delete">Ya, Lanjutkan</button>
        </x-slot:footer>
    </x-modal>
</div>
