<div class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <span class="badge-info">Aset &amp; Sirkulasi</span>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900">Buku Besar Galon &amp; Pelacakan Kerusakan</h1>
            <p class="muted mt-0.5">
                Saldo galon dihitung dari total diserahkan dikurangi total kembali, bukan nilai tersimpan.
            </p>
        </div>
        <button type="button" wire:click="openDefect" class="btn-primary" @disabled(! $gallon19LiterItem)>
            <x-icon name="plus" class="size-4" />
            Catat Kerusakan
        </button>
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @error('compensation')
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $message }}</div>
    @enderror

    @if (! $gallon19LiterItem)
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Catatan kerusakan membutuhkan satu barang aktif kategori Galon dengan nama yang mencantumkan 19L. Tambahkan atau aktifkan barang tersebut di Master Data.
        </div>
    @endif

    {{-- KPIs --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card card-pad">
            <p class="stat-label">Total Galon Diserahkan</p>
            <p class="stat-value">{{ angka($totalDelivered) }} <span class="text-base font-semibold text-slate-400">Galon</span></p>
        </div>
        <div class="card card-pad">
            <p class="stat-label">Total Galon Kembali</p>
            <p class="stat-value">{{ angka($totalReturned) }} <span class="text-base font-semibold text-slate-400">Galon</span></p>
        </div>
        <div class="card card-pad bg-brand-600 text-white">
            <p class="text-[13px] font-medium text-brand-100">Dipinjam Pelanggan</p>
            <p class="mt-2 text-3xl font-bold tracking-tight">{{ angka($totalDelivered - $totalReturned) }}
                <span class="text-base font-semibold text-brand-200">Galon</span></p>
            <p class="mt-2 text-[11px] text-brand-100">{{ $outstandingCustomers }} pelanggan masih meminjam</p>
        </div>
        <div class="card card-pad">
            <p class="stat-label">Rusak Tercatat</p>
            <p class="stat-value text-rose-600">{{ angka($defectQuantity) }} <span class="text-base font-semibold text-slate-400">Unit</span></p>
            <p class="mt-2 text-[11px] text-slate-400">{{ $pendingCompensation }} kompensasi menunggu</p>
        </div>
    </div>

    {{-- Ledger --}}
    <div class="card">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-hairline px-5 py-3.5">
            <h2 class="section-title">Riwayat Buku Besar</h2>
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-icon name="search" class="size-4" />
                    </span>
                    <input type="text" wire:model.live.debounce.300ms="search"
                        class="field w-64 pl-9" placeholder="Cari pelanggan atau no. nota…">
                </div>
                <select wire:model.live="filter" class="field w-auto">
                    <option value="all">Semua</option>
                    <option value="outstanding">Masih Meminjam</option>
                </select>
            </div>
        </div>

        @if ($entries->isEmpty())
            <x-empty-state title="Belum ada entri buku besar"
                description="Entri dibuat otomatis saat pengantaran ditandai terkirim untuk pelanggan terdaftar." icon="droplet" />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>No. Nota</th>
                            <th>Pelanggan</th>
                            <th class="text-center">Keluar</th>
                            <th class="text-center">Kembali</th>
                            <th class="text-center">Selisih</th>
                            <th>Pengantaran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($entries as $entry)
                            <tr>
                                <td class="whitespace-nowrap">{{ tanggal_id($entry->entry_date) }}</td>
                                <td class="font-semibold text-brand-700">{{ $entry->order?->invoice_no ?? '-' }}</td>
                                <td class="font-medium text-slate-800">{{ $entry->customer?->customer_name ?? '-' }}</td>
                                <td class="text-center font-semibold">{{ $entry->qty_delivered }}</td>
                                <td class="text-center font-semibold">{{ $entry->qty_returned }}</td>
                                <td class="text-center">
                                    <x-badge :tone="$entry->netChange() > 0 ? 'warning' : 'success'">
                                        {{ $entry->netChange() > 0 ? '+' : '' }}{{ $entry->netChange() }}
                                    </x-badge>
                                </td>
                                <td class="text-[12px] text-slate-500">
                                    {{ $entry->delivery_id ? 'DLV-'.str_pad((string) $entry->delivery_id, 3, '0', STR_PAD_LEFT) : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-hairline px-5 py-3">
                {{ $entries->links() }}
            </div>
        @endif
    </div>

    {{-- Defects --}}
    <div class="card">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-hairline px-5 py-3.5">
            <div>
                <h2 class="section-title">Laporan Kerusakan</h2>
            <p class="muted mt-0.5">Kerusakan dicatat untuk galon kosong 19 liter. Jurnal kompensasi hanya dibuat setelah dibayar.</p>
            </div>
        </div>

        @if ($defects->isEmpty())
            <x-empty-state title="Belum ada laporan kerusakan" description="Catat galon kosong 19 liter yang bocor, retak, pecah, atau rusak." icon="warning" />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Barang</th>
                            <th>Pelanggan</th>
                            <th>Sumber</th>
                            <th class="text-center">Qty</th>
                            <th class="text-right">Kompensasi</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($defects as $defect)
                            <tr>
                                <td class="whitespace-nowrap">{{ tanggal_id($defect->report_date) }}</td>
                                <td>
                                    <p class="font-medium text-slate-800">{{ $defect->item?->item_name ?? '-' }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $defect->defect_type }}</p>
                                </td>
                                <td class="font-medium text-slate-700">{{ $defect->customer?->customer_name ?? '—' }}</td>
                                <td class="text-[12px]">{{ $defect->defect_source->label() }}</td>
                                <td class="text-center font-semibold">{{ $defect->quantity }}</td>
                                <td class="text-right font-semibold">{{ rupiah($defect->compensation_amount) }}</td>
                                <td>
                                    <x-badge :tone="$defect->compensation_status->tone()">
                                        {{ $defect->compensation_status->label() }}
                                    </x-badge>
                                </td>
                                <td>
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        <button type="button" wire:click="editDefect({{ $defect->defect_id }})" class="btn-secondary btn-sm">Ubah</button>
                                        @if ($defect->compensation_status === \App\Enums\CompensationStatus::PAID || $defect->journal)
                                            <button type="button" class="btn-ghost btn-sm text-slate-400" disabled title="Tidak dapat dihapus karena sudah tercatat di jurnal">Hapus</button>
                                        @else
                                            <button type="button" wire:confirm="Hapus laporan kerusakan ini?" wire:click="deleteDefect({{ $defect->defect_id }})" class="btn-ghost btn-sm text-rose-600">Hapus</button>
                                        @endif
                                        @if ($defect->compensation_status === \App\Enums\CompensationStatus::PENDING)
                                            <button type="button" wire:click="markCompensationPaid({{ $defect->defect_id }})" class="btn-primary btn-sm">Tandai Dibayar</button>
                                        @elseif ($defect->journal)
                                            <span class="badge-success">Jurnal dibuat</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-hairline px-5 py-3">
                {{ $defects->links() }}
            </div>
        @endif
    </div>

    {{-- Defect modal --}}
    <x-modal name="showDefectModal" :title="$editingDefectId ? 'Ubah Laporan Kerusakan' : 'Catat Laporan Kerusakan'">
        <div class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label">Barang</label>
                    <div class="field bg-slate-50 text-slate-600">{{ $defectItemName }}</div>
                    @error('defectItemName') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label">Sumber Kerusakan</label>
                    <select wire:model.live="defectSource" class="field">
                        @foreach (\App\Enums\DefectSource::options() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="field-label">Tanggal Laporan</label>
                <input type="date" wire:model="reportDate" class="field">
                @error('reportDate') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            @if ($defectSource !== 'INTERNAL')
                <div>
                    <label class="field-label">Pelanggan (opsional)</label>
                    <select wire:model="customerId" class="field">
                        <option value="">Tanpa pelanggan</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->customer_id }}">{{ $customer->customer_name }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <p class="rounded-lg bg-slate-50 px-3 py-2 text-[12px] text-slate-500">
                    Kerusakan internal tidak dibebankan kepada pelanggan.
                </p>
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label">Jenis Kerusakan</label>
                    <select wire:model="defectType" class="field">
                        <option value="">Pilih jenis kerusakan…</option>
                        <option value="BOCOR">Bocor</option>
                        <option value="RETAK">Retak</option>
                        <option value="PECAH">Pecah</option>
                        <option value="LEHER_RUSAK">Leher galon rusak</option>
                        <option value="OTHER">Lainnya</option>
                    </select>
                    @error('defectType') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                    @if ($defectType === 'OTHER')
                        <input type="text" wire:model="customDefectType" class="field mt-2" placeholder="Tuliskan jenis kerusakan">
                        @error('customDefectType') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                    @endif
                </div>
                <div>
                    <label class="field-label">Jumlah</label>
                    <input type="number" min="1" wire:model="quantity" class="field">
                    @error('quantity') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="field-label">Tindakan</label>
                <select wire:model="actionTaken" class="field">
                    <option value="">Pilih tindakan…</option>
                    <option value="GANTI_RUGI">Ganti rugi</option>
                    <option value="AFKIR">Afkir</option>
                    <option value="PERBAIKAN">Perbaikan</option>
                    <option value="OTHER">Lainnya</option>
                </select>
                @error('actionTaken') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                @if ($actionTaken === 'OTHER')
                    <input type="text" wire:model="customActionTaken" class="field mt-2" placeholder="Tuliskan tindakan">
                    @error('customActionTaken') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                @endif
            </div>

            @if ($compensationLocked)
                <div class="rounded-lg bg-slate-50 px-3 py-2 text-[12px] text-slate-600">
                    Kompensasi sudah dibayar atau masuk jurnal keuangan, jadi status dan nominalnya dikunci. Data kerusakannya masih dapat diperbaiki.
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="field-label">Status Kompensasi</label>
                        <select wire:model.live="compensationStatus" class="field">
                            @foreach (\App\Enums\CompensationStatus::options() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="field-label">Nominal Kompensasi</label>
                        <input type="number" min="0" step="500" wire:model="compensationAmount" class="field">
                        @error('compensationAmount') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            @endif

            <div>
                <label class="field-label">Deskripsi</label>
                <textarea wire:model="description" rows="2" class="field" placeholder="Keterangan tambahan"></textarea>
            </div>

            @if ($compensationStatus === 'PAID')
                <p class="rounded-lg bg-emerald-50 px-3 py-2 text-[12px] text-emerald-700">
                    Kompensasi berstatus dibayar akan langsung membuat jurnal pemasukan.
                </p>
            @endif
        </div>

        <x-slot:footer>
            <button type="button" class="btn-secondary" wire:click="$set('showDefectModal', false)">Batal</button>
            <button type="button" class="btn-primary" wire:click="saveDefect">{{ $editingDefectId ? 'Simpan Perubahan' : 'Simpan' }}</button>
        </x-slot:footer>
    </x-modal>
</div>
