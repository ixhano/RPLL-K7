<div class="space-y-5" wire:poll.60s>
    {{-- Page heading --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <span class="badge-info">Operasional Harian</span>
                <span class="text-[12px] text-slate-400">· {{ now()->translatedFormat('l, d F Y') }}</span>
            </div>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900">Ringkasan Operasional &amp; Distribusi</h1>
        </div>
        <div class="flex items-center gap-2">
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

        <a href="{{ route('finance.index') }}" wire:navigate class="card card-pad transition hover:border-brand-200">
            <div class="flex items-start justify-between">
                <p class="stat-label">Kas Bersih Hari Ini</p>
                <span class="flex size-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <x-icon name="trending-up" class="size-5" />
                </span>
            </div>
            <p @class([
                'stat-value',
                'text-emerald-700' => $netCashToday > 0,
                'text-rose-600' => $netCashToday < 0,
            ])>{{ rupiah($netCashToday) }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px]">
                <span class="badge-success">+{{ rupiah($incomeToday) }}</span>
                <span class="badge-danger">-{{ rupiah($expenseToday) }}</span>
            </div>
        </a>

        <a href="{{ route('gallons.index') }}" wire:navigate class="card card-pad transition hover:border-brand-200">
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
        </a>

        <div class="card card-pad">
            <div class="flex items-start justify-between">
                <p class="stat-label">Pengiriman Menunggu Laporan</p>
                <span class="flex size-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                    <x-icon name="photo" class="size-5" />
                </span>
            </div>
            <p class="stat-value">{{ angka($pendingDeliveries) }} <span class="text-base font-semibold text-slate-400">Tugas</span></p>
            <div class="mt-3">
                @if ($pendingDeliveries > 0)
                    <a href="{{ route('deliveries.index') }}" wire:navigate class="badge-danger">Perlu dicatat Admin</a>
                @else
                    <span class="badge-success">Tidak ada laporan tertunda</span>
                @endif
            </div>
        </div>
    </div>

    {{-- 7-day sales chart --}}
    <div class="card card-pad">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="section-title flex items-center gap-2">
                    <x-icon name="chart-bar" class="size-4 text-brand-600" />
                    Tren Penjualan 7 Hari Terakhir
                </h2>
                <p class="muted mt-0.5">Total nota lunas per hari selama seminggu terakhir</p>
            </div>
            <div class="text-right">
                <p class="stat-label">Total 7 Hari</p>
                <p class="text-lg font-bold text-slate-900">{{ rupiah($weeklyTotal) }}</p>
            </div>
        </div>

        <div class="mt-5 grid h-40 grid-cols-7 items-end gap-2 sm:gap-4">
            @foreach ($weeklySales as $day)
                @php
                    $heightPct = $day['total'] > 0
                        ? max(10, round(($day['total'] / $weeklyMax) * 100))
                        : 4;
                @endphp
                <div class="group flex h-full flex-col items-center justify-end gap-1.5"
                    title="{{ $day['date'] }}: {{ rupiah($day['total']) }} ({{ $day['orders'] }} nota)">
                    <span class="text-[11px] font-medium text-slate-500 opacity-0 transition group-hover:opacity-100">
                        {{ $day['orders'] }}x
                    </span>
                    <div class="flex w-full max-w-12 flex-1 items-end">
                        <div @class([
                            'w-full rounded-t-lg transition-all',
                            'bg-brand-600' => $day['is_today'],
                            'bg-brand-200 group-hover:bg-brand-400' => ! $day['is_today'] && $day['total'] > 0,
                            'bg-slate-100' => $day['total'] <= 0,
                        ]) style="height: {{ $heightPct }}%"></div>
                    </div>
                    <div class="text-center leading-tight">
                        <p @class([
                            'text-[11px] font-semibold',
                            'text-brand-700' => $day['is_today'],
                            'text-slate-600' => ! $day['is_today'],
                        ])>{{ $day['label'] }}</p>
                        <p class="hidden text-[10px] text-slate-400 sm:block">{{ $day['date'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-3">
        {{-- Active deliveries --}}
        <div class="card xl:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-hairline px-5 py-4">
                <div>
                    <h2 class="section-title">Pengiriman Aktif &amp; Laporan Driver</h2>
                    <p class="muted mt-0.5">Klik pengiriman untuk melihat nota, laporan aktual, atau foto bukti</p>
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
                                <th>Bukti Foto</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($activeDeliveries as $delivery)
                                @php
                                    $latestReceipt = $delivery->receipts->sortByDesc('receipt_id')->first();
                                    $rowUrl = $delivery->order
                                        ? route('pos.show', $delivery->order)
                                        : route('deliveries.index');
                                @endphp
                                <tr class="cursor-pointer transition hover:bg-slate-50/80">
                                    <td class="font-semibold text-brand-700">
                                        <a href="{{ $rowUrl }}" wire:navigate class="hover:underline">
                                            DLV-{{ str_pad((string) $delivery->delivery_id, 3, '0', STR_PAD_LEFT) }}
                                        </a>
                                    </td>
                                    <td>
                                        <a href="{{ $rowUrl }}" wire:navigate class="block">
                                            <p class="font-semibold text-slate-800">{{ $delivery->order?->customer?->customer_name ?? 'Walk-in' }}</p>
                                            <p class="text-[12px] text-slate-500">
                                                {{ $delivery->order?->delivery_address ?? 'Ambil langsung di toko' }}
                                            </p>
                                        </a>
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
                                            <x-badge :tone="$latestReceipt->upload_status->tone()">{{ $latestReceipt->upload_status->label() }}</x-badge>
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
        <div class="card flex flex-col">
            <div class="flex items-start justify-between border-b border-hairline px-5 py-4">
                <div>
                    <h2 class="section-title flex items-center gap-2">
                        <x-icon name="warning" class="size-4 text-amber-500" />
                        Stok Perlu Restock
                    </h2>
                    <p class="muted mt-0.5">Barang operasional di bawah batas minimum</p>
                </div>
                @if ($criticalItemsCount > 0)
                    <span class="badge-danger">{{ $criticalItemsCount }} Kritis</span>
                @endif
            </div>

            <div class="flex-1 space-y-3 px-5 py-4">
                @forelse ($criticalItems as $item)
                    <div class="rounded-xl bg-slate-50 p-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[13px] font-semibold text-slate-800">{{ $item->item_name }}</p>
                            <span class="text-[12px] font-bold text-rose-600">
                                {{ angka($item->stock_qty) }} / {{ angka($item->reorder_point) }}
                            </span>
                        </div>
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                            <div class="h-full rounded-full bg-rose-500"
                                style="width: {{ min(100, max(4, $item->reorder_point > 0 ? ($item->stock_qty / $item->reorder_point) * 100 : 4)) }}%">
                            </div>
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
</div>
