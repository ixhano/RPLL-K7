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
                    placeholder="Cari nama pegawai atau telepon…">
            </div>
            <button type="button" wire:click="create" class="btn-primary">
                <x-icon name="plus" class="size-4" />
                Tambah Pegawai
            </button>
        </div>

        @if ($employees->isEmpty())
            <x-empty-state title="Belum ada pegawai" description="Driver tercatat sebagai pegawai tanpa akun login." icon="users" />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama Pegawai</th>
                            <th>Peran</th>
                            <th>Telepon</th>
                            <th>Akun Login</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            <tr>
                                <td class="font-semibold text-slate-800">{{ $employee->employee_name }}</td>
                                <td>
                                    <x-badge :tone="$employee->isAdmin() ? 'info' : 'neutral'">{{ $employee->role->label() }}</x-badge>
                                </td>
                                <td class="text-[12px]">{{ $employee->phone ?? '-' }}</td>
                                <td class="text-[12px]">
                                    @if ($employee->user)
                                        <span class="font-medium text-slate-700">{{ $employee->user->username }}</span>
                                    @else
                                        <span class="text-slate-400">Tanpa akun</span>
                                    @endif
                                </td>
                                <td>
                                    <x-badge :tone="$employee->is_active ? 'success' : 'neutral'">
                                        {{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-badge>
                                </td>
                                <td class="text-right">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" wire:click="edit({{ $employee->employee_id }})"
                                            class="btn-ghost btn-sm">Ubah</button>
                                        <button type="button" wire:click="confirmDelete({{ $employee->employee_id }})"
                                            class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-hairline px-5 py-3">{{ $employees->links() }}</div>
        @endif
    </div>

    <x-modal name="showModal" :title="$editingId ? 'Ubah Pegawai' : 'Tambah Pegawai'">
        <div class="space-y-4">
            <div>
                <label class="field-label">Nama Pegawai</label>
                <input type="text" wire:model="employee_name" class="field" placeholder="Dedi">
                @error('employee_name') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label">Peran</label>
                    <select wire:model.live="role" class="field">
                        <option value="DRIVER">Driver</option>
                        <option value="ADMIN">Admin</option>
                    </select>
                </div>
                <div>
                    <label class="field-label">Telepon</label>
                    <input type="text" wire:model="phone" class="field" placeholder="0812-3456-7890">
                </div>
            </div>

            <label class="flex items-center gap-2 text-[13px] text-slate-600">
                <input type="checkbox" wire:model="is_active" class="size-4 rounded border-slate-300 text-brand-600">
                Pegawai aktif
            </label>

            @if ($role === 'ADMIN')
                <p class="rounded-lg bg-brand-50 px-3 py-2 text-[12px] text-brand-700">
                    Admin wajib memiliki akun login. Hanya pegawai ber-role Admin yang dapat masuk ke aplikasi.
                </p>
            @endif

            @if ($role === 'ADMIN' || $createAccount)
                <div class="space-y-4 rounded-xl border border-hairline p-4">
                    <p class="text-[13px] font-semibold text-slate-700">Akun Login</p>

                    <div>
                        <label class="field-label">Nama Pengguna</label>
                        <input type="text" wire:model="username" class="field" placeholder="admin" autocomplete="off">
                        @error('username') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="field-label">
                            Kata Sandi
                            @if ($editingId)
                                <span class="font-normal text-slate-400">(kosongkan bila tidak diubah)</span>
                            @endif
                        </label>
                        <input type="password" wire:model="password" class="field" autocomplete="new-password">
                        @error('password') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            @else
                <label class="flex items-center gap-2 text-[13px] text-slate-600">
                    <input type="checkbox" wire:model.live="createAccount" class="size-4 rounded border-slate-300 text-brand-600">
                    Buat akun login untuk pegawai ini
                </label>
            @endif
        </div>

        <x-slot:footer>
            <button type="button" class="btn-secondary" wire:click="$set('showModal', false)">Batal</button>
            <button type="button" class="btn-primary" wire:click="save">Simpan</button>
        </x-slot:footer>
    </x-modal>

    <x-modal name="showDeleteModal" title="Hapus Pegawai?">
        <p class="text-sm text-slate-600">
            Pegawai dengan riwayat transaksi akan dinonaktifkan dan akun loginnya dicabut, bukan dihapus permanen.
        </p>
        <x-slot:footer>
            <button type="button" class="btn-secondary" wire:click="$set('showDeleteModal', false)">Batal</button>
            <button type="button" class="btn-danger" wire:click="delete">Ya, Lanjutkan</button>
        </x-slot:footer>
    </x-modal>
</div>
