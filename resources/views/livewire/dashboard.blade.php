<div class="space-y-5">
    {{-- Page heading --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <span class="badge-info">Operasional Harian</span>
                <span class="text-[12px] text-slate-400">· Shift Pagi (08:00 – 17:00 WIB)</span>
            </div>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900">Ringkasan Operasional &amp; Distribusi</h1>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" wire:click="$refresh" class="btn-secondary">
                <x-icon name="refresh" class="size-4" />
                Refresh Data
            </button>
            <a href="{{ route('pos.index') }}" wire:navigate class="btn-primary">
                <x-icon name="calculator" class="size-4" />
                Buka Smart POS
            </a>
        </div>
    </div>

    {{-- KPI cards --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card card-pad">
            <div class="flex items-start justify-between">
                <p class="stat-label">Penjualan Hari Ini</p>
                <span class="flex size-9 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                    <x-icon name="banknotes" class="size-5" />
                </span>
            </div>
            <p class="stat-value">{{ rupiah($salesToday) }}</p>
            <div class="mt-3 flex items-center gap-2">
                @if ($salesTrend === null)
                    <span class="badge-neutral">Belum ada pembanding</span>
                @else
                    <span @class(['badge-success' => $salesTrend >= 0, 'badge-danger' => $salesTrend < 0])>
                        {{ $salesTrend >= 0 ? '+' : '' }}{{ $salesTrend }}% vs kemarin
                    </span>
                @endif
                <span class="text-[11px] text-slate-400">{{ $paidOrdersToday }} nota lunas</span>
            </div>
        </div>

        <div class="card card-pad">
            <div class="flex items-start justify-between">
                <p class="stat-label">Galon Aktif Beredar</p>
                <span class="flex size-9 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                    <x-icon name="droplet" class="size-5" />
                </span>
            </div>
            <p class="stat-value">{{ angka($gallonsOut) }} <span class="text-base font-semibold text-slate-400">Galon</span></p>
            <div class="mt-3 flex items-center gap-2 text-[11px] text-slate-400">
                <span class="badge-info">{{ $customersWithGallons }} pelanggan</span>
                <span>tercatat di buku besar</span>
            </div>
        </div>

        <div class="card card-pad">
            <div class="flex items-start justify-between">
                <p class="stat-label">Pengiriman Tertunda</p>
                <span class="flex size-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                    <x-icon name="truck" class="size-5" />
                </span>
            </div>
            <p class="stat-value">{{ angka($pendingDeliveries) }} <span class="text-base font-semibold text-slate-400">Pengiriman</span></p>
            <div class="mt-3 flex items-center gap-2 text-[11px] text-slate-400">
                <span class="badge-warning">{{ $activeRoutes }} rute hari ini</span>
                <span>menunggu laporan driver</span>
            </div>
        </div>

        <div class="card card-pad">
            <div class="flex items-start justify-between">
                <p class="stat-label">Struk OCR Perlu Review</p>
                <span class="flex size-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                    <x-icon name="photo" class="size-5" />
                </span>
            </div>
            <p class="stat-value">{{ angka($ocrReview) }} <span class="text-base font-semibold text-slate-400">Struk</span></p>
            <div class="mt-3">
                @if ($ocrReview > 0)
                    <a href="{{ route('deliveries.index') }}" wire:navigate class="badge-danger">Perlu validasi segera</a>
                @else
                    <span class="badge-success">Semua struk tervalidasi</span>
                @endif
            </div>
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-3">
        {{-- Active deliveries --}}
        <div class="card xl:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-hairline px-5 py-4">
                <div>
                    <h2 class="section-title">Pengiriman Aktif &amp; Laporan Driver</h2>
                    <p class="muted mt-0.5">Pemantauan status pengiriman serta validasi struk pembayaran</p>
                </div>
                <a href="{{ route('deliveries.index') }}" wire:navigate class="btn-secondary btn-sm">
                    Lihat semua
                    <x-icon name="arrow-right" class="size-3.5" />
                </a>
            </div>

            @if ($activeDeliveries->isEmpty())
                <x-empty-state title="Belum ada pengiriman aktif"
                    description="Buat nota bertipe antar dari Smart POS untuk mulai menjadwalkan pengiriman."
                    icon="truck" />
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID Kirim</th>
                                <th>Pelanggan</th>
                                <th>Driver</th>
                                <th>Status Kirim</th>
                                <th>Status Struk</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($activeDeliveries as $delivery)
                                @php
                                    $latestReceipt = $delivery->receipts->sortByDesc('receipt_id')->first();
                                @endphp
                                <tr>
                                    <td class="font-semibold text-brand-700">DLV-{{ str_pad((string) $delivery->delivery_id, 3, '0', STR_PAD_LEFT) }}</td>
                                    <td>
                                        <p class="font-semibold text-slate-800">{{ $delivery->order?->customer?->customer_name ?? 'Walk-in' }}</p>
                                        <p class="text-[12px] text-slate-500">
                                            {{ $delivery->order?->delivery_address ?? 'Ambil langsung di toko' }}
                                        </p>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <span class="flex size-7 items-center justify-center rounded-full bg-brand-50 text-[10px] font-bold text-brand-700">
                                                {{ strtoupper(substr($delivery->route?->driver?->employee_name ?? '-', 0, 2)) }}
                                            </span>
                                            <span class="text-[13px]">{{ $delivery->route?->driver?->employee_name ?? '-' }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <x-badge :tone="$delivery->delivery_status->tone()">{{ $delivery->delivery_status->label() }}</x-badge>
                                    </td>
                                    <td>
                                        @if ($latestReceipt)
                                            <x-badge :tone="$latestReceipt->validation_status->tone()">{{ $latestReceipt->validation_status->label() }}</x-badge>
                                        @else
                                            <span class="badge-neutral">Belum ada foto</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Restock alerts --}}
        <div class="card">
            <div class="flex items-start justify-between border-b border-hairline px-5 py-4">
                <div>
                    <h2 class="section-title flex items-center gap-2">
                        <x-icon name="sparkles" class="size-4 text-brand-500" />
                        Restock 30 Hari
                    </h2>
                    <p class="muted mt-0.5">Prediksi kebutuhan barang operasional</p>
                </div>
                @if ($criticalItems->isNotEmpty())
                    <span class="badge-danger">{{ $criticalItems->count() }} Kritis</span>
                @endif
            </div>

            <div class="space-y-3 px-5 py-4">
                @forelse ($criticalItems as $item)
                    <div class="rounded-xl bg-slate-50 p-3.5">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-[13px] font-semibold text-slate-800">{{ $item->item_name }}</p>
                            <span class="badge-warning">Stok Rendah</span>
                        </div>
                        <div class="mt-2 flex items-center justify-between text-[12px]">
                            <span class="text-slate-500">Stok saat ini</span>
                            <span class="font-bold text-rose-600">{{ angka($item->stock_qty) }} pcs</span>
                        </div>
                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                            <div class="h-full rounded-full bg-rose-500"
                                style="width: {{ min(100, max(4, $item->reorder_point > 0 ? ($item->stock_qty / $item->reorder_point) * 100 : 4)) }}%">
                            </div>
                        </div>
                        <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-400">
                            <span>Reorder point: {{ angka($item->reorder_point) }}</span>
                            <span>Kemasan: {{ angka($item->pack_size) }}</span>
                        </div>
                    </div>
                @empty
                    <x-empty-state title="Stok aman" description="Tidak ada barang operasional di bawah reorder point." icon="cube" />
                @endforelse
            </div>

            <div class="border-t border-hairline px-5 py-3">
                <a href="{{ route('inventory.index') }}" wire:navigate class="btn-primary w-full">
                    <x-icon name="cube" class="size-4" />
                    Kelola Persediaan
                </a>
            </div>
        </div>
    </div>

    {{-- Finance snapshot --}}
    <div class="card card-pad">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="section-title">Arus Kas Hari Ini</h2>
                <p class="muted mt-0.5">Dihitung dari jurnal transaksi, bukan angka tersimpan terpisah</p>
            </div>
            <div class="flex flex-wrap items-center gap-6">
                <div>
                    <p class="stat-label">Pemasukan</p>
                    <p class="text-lg font-bold text-emerald-600">{{ rupiah($incomeToday) }}</p>
                </div>
                <div>
                    <p class="stat-label">Pengeluaran</p>
                    <p class="text-lg font-bold text-rose-600">{{ rupiah($expenseToday) }}</p>
                </div>
                <div>
                    <p class="stat-label">Selisih</p>
                    <p class="text-lg font-bold text-slate-900">{{ rupiah($incomeToday - $expenseToday) }}</p>
                </div>
                <a href="{{ route('finance.index') }}" wire:navigate class="btn-secondary btn-sm">
                    Laporan lengkap
                    <x-icon name="arrow-right" class="size-3.5" />
                </a>
            </div>
        </div>
    </div>
</div>
