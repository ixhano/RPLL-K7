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
                    placeholder="Cari nama pelanggan atau nomor telepon…">
            </div>
            <button type="button" wire:click="create" class="btn-primary">
                <x-icon name="plus" class="size-4" />
                Tambah Pelanggan
            </button>
        </div>

        @if ($customers->isEmpty())
            <x-empty-state title="Belum ada pelanggan"
                description="Tambahkan pelanggan terdaftar untuk melacak saldo galon." icon="users" />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama Pelanggan</th>
                            <th>Telepon / WA</th>
                            <th>Alamat</th>
                            <th>Tipe</th>
                            <th class="text-center">Saldo Galon</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($customers as $customer)
                            @php $balance = (int) $customer->total_delivered - (int) $customer->total_returned; @endphp
                            <tr>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex size-8 items-center justify-center rounded-full bg-brand-50 text-[11px] font-bold text-brand-700">
                                            {{ strtoupper(substr($customer->customer_name, 0, 2)) }}
                                        </span>
                                        <span class="font-semibold text-slate-800">{{ $customer->customer_name }}</span>
                                    </div>
                                </td>
                                <td class="text-[12px]">{{ $customer->phone ?? '-' }}</td>
                                <td class="max-w-[220px] truncate text-[12px]">{{ $customer->address ?? '-' }}</td>
                                <td class="text-[12px]">{{ $customer->customer_type }}</td>
                                <td class="text-center">
                                    <x-badge :tone="$balance > 0 ? 'warning' : 'neutral'">{{ $balance }} Galon</x-badge>
                                </td>
                                <td>
                                    <x-badge :tone="$customer->is_active ? 'success' : 'neutral'">
                                        {{ $customer->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-badge>
                                </td>
                                <td class="text-right">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" wire:click="edit({{ $customer->customer_id }})"
                                            class="btn-ghost btn-sm">Ubah</button>
                                        <button type="button" wire:click="confirmDelete({{ $customer->customer_id }})"
                                            class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-hairline px-5 py-3">
                {{ $customers->links() }}
            </div>
        @endif
    </div>

    {{-- Form modal --}}
    <x-modal name="showModal" :title="$editingId ? 'Ubah Pelanggan' : 'Tambah Pelanggan'">
        <div class="space-y-4">
            <div>
                <label class="field-label">Nama Pelanggan</label>
                <input type="text" wire:model="customer_name" class="field" placeholder="Bu Sari">
                @error('customer_name') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label">Telepon / WA</label>
                    <input type="text" wire:model="phone" class="field" placeholder="0812-3456-7890">
                    @error('phone') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label">Tipe Pelanggan</label>
                    <select wire:model="customer_type" class="field">
                        <option value="RETAIL">Ritel</option>
                        <option value="GROSIR">Grosir</option>
                        <option value="KANTOR">Kantor / Institusi</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="field-label">Alamat</label>
                <input type="text" wire:model="address" class="field" placeholder="Jl. Melati No. 14">
                @error('address') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 text-[13px] text-slate-600">
                <input type="checkbox" wire:model="is_active" class="size-4 rounded border-slate-300 text-brand-600">
                Pelanggan aktif
            </label>
        </div>

        <x-slot:footer>
            <button type="button" class="btn-secondary" wire:click="$set('showModal', false)">Batal</button>
            <button type="button" class="btn-primary" wire:click="save">Simpan</button>
        </x-slot:footer>
    </x-modal>

    {{-- Delete confirmation --}}
    <x-modal name="showDeleteModal" title="Hapus Pelanggan?">
        <p class="text-sm text-slate-600">
            Pelanggan dengan riwayat transaksi tidak akan dihapus permanen, melainkan dinonaktifkan agar histori tetap utuh.
        </p>
        <x-slot:footer>
            <button type="button" class="btn-secondary" wire:click="$set('showDeleteModal', false)">Batal</button>
            <button type="button" class="btn-danger" wire:click="delete">Ya, Lanjutkan</button>
        </x-slot:footer>
    </x-modal>
</div>
