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
                    placeholder="Cari nama barang operasional…">
            </div>
            <button type="button" wire:click="create" class="btn-primary">
                <x-icon name="plus" class="size-4" />
                Tambah Barang
            </button>
        </div>

        @if ($items->isEmpty())
            <x-empty-state title="Belum ada barang operasional"
                description="Filter, tutup galon, galon kosong, dan segel dicatat di sini." icon="cube" />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Kategori</th>
                            <th>Supplier</th>
                            <th class="text-center">Kemasan</th>
                            <th class="text-center">Stok</th>
                            <th class="text-center">Reorder</th>
                            <th class="text-right">Harga Satuan</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr>
                                <td class="font-semibold text-slate-800">{{ $item->item_name }}</td>
                                <td class="text-[12px]">{{ $item->item_category }}</td>
                                <td class="text-[12px]">{{ $item->supplier?->supplier_name ?? '-' }}</td>
                                <td class="text-center">{{ angka($item->pack_size) }}</td>
                                <td class="text-center font-semibold">{{ angka($item->stock_qty) }}</td>
                                <td class="text-center text-slate-500">{{ angka($item->reorder_point) }}</td>
                                <td class="text-right">{{ rupiah($item->unit_cost) }}</td>
                                <td class="text-right">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" wire:click="edit({{ $item->item_id }})"
                                            class="btn-ghost btn-sm">Ubah</button>
                                        <button type="button" wire:click="confirmDelete({{ $item->item_id }})"
                                            class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-hairline px-5 py-3">{{ $items->links() }}</div>
        @endif
    </div>

    <x-modal name="showModal" :title="$editingId ? 'Ubah Barang Operasional' : 'Tambah Barang Operasional'" maxWidth="max-w-2xl">
        <div class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label">Nama Barang</label>
                    <input type="text" wire:model="item_name" class="field" placeholder="Tutup Galon Higienis">
                    @error('item_name') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label">Kategori</label>
                    <select wire:model="item_category" class="field">
                        <option value="TUTUP">Tutup Galon</option>
                        <option value="FILTER">Filter</option>
                        <option value="GALON">Galon</option>
                        <option value="SEGEL">Segel</option>
                        <option value="LAINNYA">Lainnya</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="field-label">Supplier</label>
                <select wire:model="supplier_id" class="field">
                    <option value="">Tanpa supplier utama</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->supplier_id }}">{{ $supplier->supplier_name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="field-label">Isi Kemasan</label>
                    <input type="number" min="1" wire:model="pack_size" class="field">
                    @error('pack_size') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label">Stok (satuan dasar)</label>
                    <input type="number" min="0" wire:model="stock_qty" class="field">
                    @error('stock_qty') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label">Reorder Point</label>
                    <input type="number" min="0" wire:model="reorder_point" class="field">
                    @error('reorder_point') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label">Harga Satuan</label>
                    <input type="number" min="0" step="100" wire:model="unit_cost" class="field">
                    @error('unit_cost') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label">Umur Pakai (hari, opsional)</label>
                    <input type="number" min="0" wire:model="service_life_days" class="field">
                </div>
            </div>

            <label class="flex items-center gap-2 text-[13px] text-slate-600">
                <input type="checkbox" wire:model="is_active" class="size-4 rounded border-slate-300 text-brand-600">
                Barang aktif
            </label>

            <p class="rounded-lg bg-slate-50 px-3 py-2 text-[12px] text-slate-500">
                Stok disimpan dalam satuan dasar. Saat PO diterima, stok bertambah sebesar jumlah kemasan × isi kemasan.
            </p>
        </div>

        <x-slot:footer>
            <button type="button" class="btn-secondary" wire:click="$set('showModal', false)">Batal</button>
            <button type="button" class="btn-primary" wire:click="save">Simpan</button>
        </x-slot:footer>
    </x-modal>

    <x-modal name="showDeleteModal" title="Hapus Barang?">
        <p class="text-sm text-slate-600">
            Barang dengan riwayat PO atau laporan kerusakan akan dinonaktifkan agar histori tetap utuh.
        </p>
        <x-slot:footer>
            <button type="button" class="btn-secondary" wire:click="$set('showDeleteModal', false)">Batal</button>
            <button type="button" class="btn-danger" wire:click="delete">Ya, Lanjutkan</button>
        </x-slot:footer>
    </x-modal>
</div>
