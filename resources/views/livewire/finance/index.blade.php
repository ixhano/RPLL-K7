<div class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <span class="badge-info">Jurnal &amp; Pelaporan</span>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900">Laporan &amp; Jurnal Keuangan</h1>
            <p class="muted mt-0.5">Pemasukan dari nota lunas dan kompensasi dibayar; pengeluaran dari penerimaan PO.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="exportCsv" class="btn-secondary">
                <x-icon name="download" class="size-4" />
                Export CSV
            </button>
            <button type="button" wire:click="exportXlsx" class="btn-primary">
                <x-icon name="download" class="size-4" />
                Export XLSX
            </button>
            <button type="button" wire:click="exportPdf" class="btn-secondary">
                <x-icon name="download" class="size-4" />
                Export PDF
            </button>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card card-pad">
            <p class="stat-label">Total Pemasukan</p>
            <p class="stat-value text-emerald-600">{{ rupiah($income) }}</p>
        </div>
        <div class="card card-pad">
            <p class="stat-label">Total Pengeluaran</p>
            <p class="stat-value text-rose-600">{{ rupiah($expense) }}</p>
        </div>
        <div class="card card-pad bg-brand-600 text-white">
            <p class="text-[13px] font-medium text-brand-100">Arus Kas Bersih (periode)</p>
            <p class="mt-2 text-3xl font-bold tracking-tight">{{ rupiah($net) }}</p>
            <p class="mt-2 text-[11px] text-brand-100">Saldo berjalan s.d. {{ tanggal_id($to) }}: {{ rupiah($runningBalance) }}</p>
        </div>
    </div>

    <div class="card">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-hairline px-5 py-4">
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="field-label">Dari Tanggal</label>
                    <input type="date" wire:model.live="from" class="field w-40">
                </div>
                <div>
                    <label class="field-label">Sampai Tanggal</label>
                    <input type="date" wire:model.live="to" class="field w-40">
                </div>
                <div>
                    <label class="field-label">Tipe</label>
                    <select wire:model.live="type" class="field w-40">
                        <option value="ALL">Semua Tipe</option>
                        <option value="INCOME">Pemasukan</option>
                        <option value="EXPENSE">Pengeluaran</option>
                    </select>
                </div>
            </div>
            <button type="button" wire:click="resetPeriod" class="btn-ghost btn-sm">
                <x-icon name="refresh" class="size-3.5" />
                Bulan Ini
            </button>
        </div>

        @if ($journals->isEmpty())
            <x-empty-state title="Belum ada jurnal"
                description="Jurnal terbentuk otomatis saat nota disimpan, PO diterima, atau kompensasi dibayar." icon="banknotes" />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Sumber</th>
                            <th>Deskripsi</th>
                            <th>Tipe</th>
                            <th class="text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($journals as $journal)
                            <tr>
                                <td class="whitespace-nowrap">{{ tanggal_id($journal->journal_date, true) }}</td>
                                <td class="text-[12px] font-medium text-brand-700">{{ $sourceLabel($journal) }}</td>
                                <td class="max-w-xs truncate" title="{{ $journalDescription($journal) }}">{{ $journalDescription($journal) }}</td>
                                <td>
                                    <x-badge :tone="$journal->journal_type->tone()">{{ $journal->journal_type->label() }}</x-badge>
                                </td>
                                <td @class([
                                    'text-right font-semibold whitespace-nowrap',
                                    'text-emerald-600' => $journal->journal_type === \App\Enums\JournalType::INCOME,
                                    'text-rose-600' => $journal->journal_type === \App\Enums\JournalType::EXPENSE,
                                ])>
                                    {{ $journal->journal_type === \App\Enums\JournalType::INCOME ? '+' : '−' }}{{ rupiah($journal->amount) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-hairline px-5 py-3">
                {{ $journals->links() }}
            </div>
        @endif
    </div>

    <p class="text-[12px] text-slate-400">
        Catatan: setiap jurnal hanya memiliki satu sumber bisnis (nota, PO, atau kompensasi) sehingga peristiwa yang sama
        tidak dapat dijurnal dua kali. Ekspor mengikuti periode dan tipe jurnal yang dipilih.
    </p>
</div>
