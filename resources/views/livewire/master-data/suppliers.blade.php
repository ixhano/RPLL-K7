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
                    placeholder="Cari nama supplier…">
            </div>
            <button type="button" wire:click="create" class="btn-primary">
                <x-icon name="plus" class="size-4" />
                Tambah Supplier
            </button>
        </div>

        @if ($suppliers->isEmpty())
            <x-empty-state title="Belum ada supplier" description="Supplier dibutuhkan untuk membuat Purchase Order." icon="building" />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Supplier</th>
                            <th>Kontak</th>
                            <th>Telepon</th>
                            <th class="text-center">Lead Time</th>
                            <th class="text-center">Barang</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($suppliers as $supplier)
                            <tr>
                                <td>
                                    <p class="font-semibold text-slate-800">{{ $supplier->supplier_name }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $supplier->address ?? '-' }}</p>
                                </td>
                                <td class="text-[12px]">{{ $supplier->contact_person ?? '-' }}</td>
                                <td class="text-[12px]">{{ $supplier->phone ?? '-' }}</td>
                                <td class="text-center text-[12px]">{{ $supplier->lead_time_days }} hari</td>
                                <td class="text-center text-[12px]">{{ $supplier->supply_items_count }}</td>
                                <td>
                                    <x-badge :tone="$supplier->is_active ? 'success' : 'neutral'">
                                        {{ $supplier->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-badge>
                                </td>
                                <td class="text-right">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" wire:click="edit({{ $supplier->supplier_id }})"
                                            class="btn-ghost btn-sm">Ubah</button>
                                        <button type="button" wire:click="confirmDelete({{ $supplier->supplier_id }})"
                                            class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-hairline px-5 py-3">{{ $suppliers->links() }}</div>
        @endif
    </div>

    <x-modal name="showModal" :title="$editingId ? 'Ubah Supplier' : 'Tambah Supplier'">
        <div class="space-y-4">
            <div>
                <label class="field-label">Nama Supplier</label>
                <input type="text" wire:model="supplier_name" class="field" placeholder="PT Kemasan Tirta">
                @error('supplier_name') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label">Nama Kontak</label>
                    <input type="text" wire:model="contact_person" class="field" placeholder="Bpk. Hendra">
                </div>
                <div>
                    <label class="field-label">Telepon</label>
                    <input type="text" wire:model="phone" class="field" placeholder="0812-3456-7890">
                </div>
            </div>

            <div>
                <label class="field-label">Alamat</label>
                <input type="text" wire:model="address" class="field">
            </div>

            <div class="w-40">
                <label class="field-label">Lead Time (hari)</label>
                <input type="number" min="0" wire:model="lead_time_days" class="field">
                @error('lead_time_days') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 text-[13px] text-slate-600">
                <input type="checkbox" wire:model="is_active" class="size-4 rounded border-slate-300 text-brand-600">
                Supplier aktif
            </label>
        </div>

        <x-slot:footer>
            <button type="button" class="btn-secondary" wire:click="$set('showModal', false)">Batal</button>
            <button type="button" class="btn-primary" wire:click="save">Simpan</button>
        </x-slot:footer>
    </x-modal>

    <x-modal name="showDeleteModal" title="Hapus Supplier?">
        <p class="text-sm text-slate-600">
            Supplier dengan riwayat Purchase Order akan dinonaktifkan agar histori pengadaan tetap utuh.
        </p>
        <x-slot:footer>
            <button type="button" class="btn-secondary" wire:click="$set('showDeleteModal', false)">Batal</button>
            <button type="button" class="btn-danger" wire:click="delete">Ya, Lanjutkan</button>
        </x-slot:footer>
    </x-modal>
</div>
