<div class="space-y-5">
    <div>
        <span class="badge-info">Jejak Aktivitas</span>
        <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900">Audit Log</h1>
        <p class="muted mt-0.5">
            Catatan perubahan data penting bersifat append-only dari sisi aplikasi dan tidak dapat disunting.
        </p>
    </div>

    <div class="card">
        <div class="flex flex-wrap items-center gap-3 border-b border-hairline px-5 py-3.5">
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                    <x-icon name="search" class="size-4" />
                </span>
                <input type="text" wire:model.live.debounce.300ms="search" class="field w-72 pl-9"
                    placeholder="Cari aksi atau deskripsi…">
            </div>
            <select wire:model.live="entityType" class="field w-auto">
                <option value="">Semua Entitas</option>
                @foreach ($entityTypes as $type)
                    <option value="{{ $type }}">{{ $type }}</option>
                @endforeach
            </select>
        </div>

        @if ($logs->isEmpty())
            <x-empty-state title="Belum ada aktivitas tercatat"
                description="Aktivitas akan muncul setelah Anda membuat nota, mengubah master data, atau memproses pengiriman."
                icon="clock" />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pelaku</th>
                            <th>Aksi</th>
                            <th>Entitas</th>
                            <th>Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="whitespace-nowrap text-[12px]">{{ tanggal_id($log->created_at, true) }}</td>
                                <td class="text-[12px]">{{ $log->employee?->employee_name ?? 'Sistem' }}</td>
                                <td><span class="badge-info">{{ $log->action }}</span></td>
                                <td class="text-[12px]">
                                    {{ $log->entity_type }}@if ($log->entity_id) #{{ $log->entity_id }} @endif
                                </td>
                                <td class="max-w-sm text-[12px] text-slate-600">{{ $log->description ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-hairline px-5 py-3">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
