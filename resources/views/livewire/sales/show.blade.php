<div class="mx-auto max-w-3xl space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('pos.index') }}" wire:navigate
                class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-slate-500 hover:text-slate-700">
                <x-icon name="chevron-left" class="size-4" />
                Kembali ke Smart POS
            </a>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Nota {{ $order->invoice_no }}</h1>
        </div>
        <button type="button" onclick="window.print()" class="btn-secondary">
            <x-icon name="printer" class="size-4" />
            Cetak Nota
        </button>
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-hairline bg-slate-50/70 px-6 py-5">
            <div class="flex items-center gap-3">
                <span class="flex size-11 items-center justify-center rounded-xl bg-brand-600 text-white">
                    <x-icon name="droplet" class="size-6" />
                </span>
                <div>
                    <p class="text-base font-bold text-slate-900">Toko Galon Sari Alam</p>
                    <p class="text-[12px] text-slate-500">Sistem Informasi Operasional</p>
                </div>
            </div>
            <div class="text-right">
                <x-badge :tone="$order->order_status === \App\Enums\OrderStatus::PAID ? 'success' : 'danger'">
                    {{ $order->order_status->label() }}
                </x-badge>
                <p class="mt-1.5 text-[12px] text-slate-500">{{ tanggal_id($order->order_date, true) }}</p>
            </div>
        </div>

        <div class="grid gap-4 border-b border-hairline px-6 py-5 sm:grid-cols-3">
            <div>
                <p class="stat-label">Pelanggan</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">{{ $order->customer?->customer_name ?? 'Walk-in' }}</p>
                <p class="text-[12px] text-slate-500">{{ $order->customer?->phone ?? 'Tanpa data pelanggan' }}</p>
            </div>
            <div>
                <p class="stat-label">Tipe Pesanan</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">{{ $order->order_type->label() }}</p>
                <p class="text-[12px] text-slate-500">{{ $order->delivery_address ?? 'Diambil langsung di toko' }}</p>
            </div>
            <div>
                <p class="stat-label">Diproses Oleh</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">{{ $order->processedBy?->employee_name ?? '-' }}</p>
                <p class="text-[12px] text-slate-500">{{ $order->payment_method->label() }}</p>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th class="text-right">Harga Satuan</th>
                        <th class="text-center">Qty</th>
                        <th class="text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->lines as $line)
                        <tr>
                            <td class="font-semibold text-slate-800">{{ $line->product?->product_name ?? 'Produk dihapus' }}</td>
                            <td class="text-right">{{ rupiah($line->unit_price) }}</td>
                            <td class="text-center">{{ $line->quantity }}</td>
                            <td class="text-right font-semibold">{{ rupiah($line->line_total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="space-y-2 border-t border-hairline bg-slate-50/70 px-6 py-5">
            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-500">Total Tagihan</span>
                <span class="text-xl font-bold text-slate-900">{{ rupiah($order->total_amount) }}</span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-500">Dibayar ({{ $order->payment_method->label() }})</span>
                <span class="font-semibold text-slate-800">{{ rupiah($order->paid_amount) }}</span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-500">Kembalian</span>
                <span class="font-semibold text-emerald-700">{{ rupiah($order->change()) }}</span>
            </div>
        </div>
    </div>

    {{-- Journal & delivery info --}}
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="card card-pad">
            <h2 class="section-title flex items-center gap-2">
                <x-icon name="banknotes" class="size-4 text-emerald-600" />
                Jurnal Keuangan
            </h2>
            @if ($order->journal)
                <div class="mt-3 space-y-1.5 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Jenis</span>
                        <x-badge :tone="$order->journal->journal_type->tone()">{{ $order->journal->journal_type->label() }}</x-badge>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Nominal</span>
                        <span class="font-semibold">{{ rupiah($order->journal->amount) }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Tanggal</span>
                        <span>{{ tanggal_id($order->journal->journal_date, true) }}</span>
                    </div>
                </div>
            @else
                <p class="muted mt-2">Belum ada jurnal untuk nota ini.</p>
            @endif
        </div>

        <div class="card card-pad">
            <h2 class="section-title flex items-center gap-2">
                <x-icon name="truck" class="size-4 text-brand-600" />
                Pengiriman
            </h2>
            @if ($order->deliveries->isEmpty())
                <p class="muted mt-2">
                    {{ $order->order_type === \App\Enums\OrderType::DELIVERY
                        ? 'Nota antar ini belum dijadwalkan ke rute.'
                        : 'Nota walk-in tidak memerlukan pengiriman.' }}
                </p>
                @if ($order->order_type === \App\Enums\OrderType::DELIVERY)
                    <a href="{{ route('deliveries.index') }}" wire:navigate class="btn-primary btn-sm mt-3">
                        Jadwalkan Pengiriman
                    </a>
                @endif
            @else
                <div class="mt-3 space-y-2">
                    @foreach ($order->deliveries as $delivery)
                        <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2">
                            <div>
                                <p class="text-[13px] font-semibold text-slate-800">
                                    DLV-{{ str_pad((string) $delivery->delivery_id, 3, '0', STR_PAD_LEFT) }}
                                </p>
                                <p class="text-[11px] text-slate-500">{{ $delivery->route?->driver?->employee_name ?? '-' }}</p>
                            </div>
                            <x-badge :tone="$delivery->delivery_status->tone()">{{ $delivery->delivery_status->label() }}</x-badge>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
