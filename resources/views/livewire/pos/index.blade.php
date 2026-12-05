<div class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <span class="badge-info">Kasir Admin</span>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900">Smart POS &amp; Entri Pesanan</h1>
            <p class="muted mt-0.5">Setiap nota lunas saat checkout. Harga produk disalin ke baris nota sebagai snapshot.</p>
        </div>
        <button type="button" wire:click="resetCart" class="btn-secondary">
            <x-icon name="refresh" class="size-4" />
            Kosongkan Keranjang
        </button>
    </div>

    @if (session('status'))
        <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <x-icon name="check" class="mt-0.5 size-4 shrink-0" />
            {{ session('status') }}
        </div>
    @endif

    @error('checkout')
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $message }}</div>
    @enderror

    <div class="grid gap-5 xl:grid-cols-3">
        {{-- Left: order form + catalog --}}
        <div class="space-y-5 xl:col-span-2">
            <div class="card card-pad space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="field-label">Pelanggan</label>
                        <select wire:model.live="customerId" class="field @error('customerId') field-error @enderror"
                            @disabled($orderType === 'DIRECT')>
                            @if ($orderType === 'DIRECT')
                                <option value="">Walk-in (tanpa pelanggan)</option>
                            @else
                                <option value="">Pilih pelanggan terdaftar…</option>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->customer_id }}">
                                        {{ $customer->customer_name }}{{ $customer->address ? ' — '.$customer->address : '' }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        @error('customerId')
                            <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p>
                        @else
                            @if ($orderType === 'DIRECT')
                                <p class="mt-1.5 text-[11px] text-slate-400">
                                    Walk-in tidak memakai pelanggan. Pilih Delivery untuk memakai pelanggan terdaftar.
                                </p>
                            @else
                                <p class="mt-1.5 text-[11px] text-slate-400">
                                    Pesanan antar wajib memakai pelanggan terdaftar agar saldo galon terlacak.
                                </p>
                            @endif
                        @enderror
                    </div>

                    <div>
                        <label class="field-label">Tipe Pesanan</label>
                        <div class="flex gap-2 rounded-xl bg-slate-100 p-1">
                            <button type="button" wire:click="setOrderType('DIRECT')"
                                @class([
                                    'flex-1 rounded-lg px-3 py-2 text-[13px] font-semibold transition',
                                    'bg-white text-brand-700 shadow-sm' => $orderType === 'DIRECT',
                                    'text-slate-500 hover:text-slate-700' => $orderType !== 'DIRECT',
                                ])>
                                Walk-in / Ambil
                            </button>
                            <button type="button" wire:click="setOrderType('DELIVERY')"
                                @class([
                                    'flex-1 rounded-lg px-3 py-2 text-[13px] font-semibold transition',
                                    'bg-white text-brand-700 shadow-sm' => $orderType === 'DELIVERY',
                                    'text-slate-500 hover:text-slate-700' => $orderType !== 'DELIVERY',
                                ])>
                                Delivery / Antar
                            </button>
                        </div>
                    </div>
                </div>

                @if ($orderType === 'DELIVERY')
                    <div>
                        <label class="field-label">Alamat Pengiriman</label>
                        <input type="text" wire:model="deliveryAddress" class="field"
                            placeholder="Jl. Melati No. 14, RT 02 / RW 05">
                        @error('deliveryAddress') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="flex items-center justify-between border-b border-hairline px-5 py-3.5">
                    <h2 class="section-title">Katalog Produk</h2>
                    <span class="text-[12px] text-slate-400">{{ $products->count() }} produk aktif</span>
                </div>

                @if ($products->isEmpty())
                    <x-empty-state title="Belum ada produk aktif"
                        description="Tambahkan produk air galon pada menu Master Data terlebih dahulu." icon="cube" />
                @else
                    <div class="grid gap-3 p-5 sm:grid-cols-2">
                        @foreach ($products as $product)
                            @php $qty = (int) ($quantities[$product->product_id] ?? 0); @endphp
                            <div @class([
                                'rounded-xl border p-4 transition',
                                'border-brand-400 bg-brand-50/40' => $qty > 0,
                                'border-hairline bg-white' => $qty === 0,
                            ])>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $product->unit }}</p>
                                <p class="mt-0.5 text-[15px] font-semibold text-slate-900">{{ $product->product_name }}</p>
                                <p class="mt-1 text-base font-bold text-brand-700">{{ rupiah($product->unit_price) }}</p>

                                <div class="mt-3 flex items-center justify-between rounded-lg bg-slate-50 p-1">
                                    <button type="button" wire:click="decrement({{ $product->product_id }})"
                                        class="flex size-8 items-center justify-center rounded-md bg-white text-slate-600 shadow-sm hover:bg-slate-100"
                                        aria-label="Kurangi jumlah {{ $product->product_name }}">
                                        <x-icon name="minus" class="size-4" />
                                    </button>
                                    <span class="text-sm font-bold text-slate-800">{{ $qty }}</span>
                                    <button type="button" wire:click="increment({{ $product->product_id }})"
                                        class="flex size-8 items-center justify-center rounded-md bg-brand-600 text-white shadow-sm hover:bg-brand-700"
                                        aria-label="Tambah jumlah {{ $product->product_name }}">
                                        <x-icon name="plus" class="size-4" />
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @error('quantities')
                    <div class="border-t border-hairline px-5 py-3 text-[12px] font-medium text-rose-600">{{ $message }}</div>
                @enderror
            </div>

            {{-- Recent orders --}}
            <div class="card">
                <div class="border-b border-hairline px-5 py-3.5">
                    <h2 class="section-title">Nota Terakhir</h2>
                </div>
                @if ($recentOrders->isEmpty())
                    <x-empty-state title="Belum ada nota" description="Nota yang Anda simpan akan tampil di sini." icon="document" />
                @else
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No. Nota</th>
                                    <th>Pelanggan</th>
                                    <th>Tipe</th>
                                    <th class="text-right">Total</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentOrders as $order)
                                    <tr>
                                        <td class="font-semibold text-brand-700">{{ $order->invoice_no }}</td>
                                        <td>{{ $order->customer?->customer_name ?? 'Walk-in' }}</td>
                                        <td><span class="badge-neutral">{{ $order->order_type->label() }}</span></td>
                                        <td class="text-right font-semibold">{{ rupiah($order->total_amount) }}</td>
                                        <td class="text-right">
                                            <a href="{{ route('pos.show', ['order' => $order->order_id]) }}" wire:navigate
                                                class="btn-ghost btn-sm">Lihat</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- Right: summary --}}
        <div class="xl:sticky xl:top-24 xl:self-start">
            <div class="card">
                <div class="flex items-center justify-between border-b border-hairline px-5 py-3.5">
                    <h2 class="section-title flex items-center gap-2">
                        <x-icon name="document" class="size-4 text-brand-600" />
                        Ringkasan Pesanan
                    </h2>
                    <span class="badge-info">{{ $orderType === 'DELIVERY' ? 'Antar' : 'Walk-in' }}</span>
                </div>

                <div class="space-y-2 px-5 py-4">
                    @forelse ($products as $product)
                        @php $qty = (int) ($quantities[$product->product_id] ?? 0); @endphp
                        @if ($qty > 0)
                            <div class="flex items-start justify-between rounded-xl bg-slate-50 px-3.5 py-2.5">
                                <div>
                                    <p class="text-[13px] font-semibold text-slate-800">{{ $product->product_name }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $qty }} × {{ rupiah($product->unit_price) }}</p>
                                </div>
                                <p class="text-[13px] font-bold text-slate-900">{{ rupiah((float) $product->unit_price * $qty) }}</p>
                            </div>
                        @endif
                    @empty
                    @endforelse

                    @if ($total <= 0)
                        <p class="py-6 text-center text-[13px] text-slate-400">Keranjang masih kosong.</p>
                    @endif
                </div>

                <div class="space-y-3 border-t border-hairline px-5 py-4">
                    <div>
                        <label class="field-label">Metode Pembayaran</label>
                        <div class="flex gap-2">
                            @foreach (\App\Enums\PaymentMethod::options() as $value => $label)
                                <button type="button" wire:click="$set('paymentMethod', '{{ $value }}')"
                                    @class([
                                        'flex-1 rounded-lg border px-3 py-2 text-[13px] font-semibold transition',
                                        'border-brand-500 bg-brand-50 text-brand-700' => $paymentMethod === $value,
                                        'border-hairline bg-white text-slate-500 hover:bg-slate-50' => $paymentMethod !== $value,
                                    ])>
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    @if ($paymentMethod === 'CASH')
                        <div>
                            <label class="field-label">Uang Diterima</label>
                            <input type="number" min="0" step="500" wire:model.live="paidAmount" class="field"
                                placeholder="0">
                            @error('paidAmount') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror

                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <button type="button" wire:click="useExactAmount"
                                    class="btn-secondary btn-sm">Uang Pas</button>
                                @foreach ([5000, 10000, 20000, 50000, 100000] as $nominal)
                                    <button type="button" wire:click="setPaidAmount({{ $nominal }})"
                                        class="btn-secondary btn-sm">{{ rupiah($nominal) }}</button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="rounded-xl bg-slate-50 px-4 py-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[13px] font-semibold text-slate-600">Total Tagihan</span>
                            <span class="text-2xl font-bold tracking-tight text-slate-900">{{ rupiah($total) }}</span>
                        </div>

                        @if ($paymentMethod === 'CASH' && $total > 0)
                            <div class="mt-2 flex items-center justify-between border-t border-hairline pt-2">
                                <span class="text-[12px] font-semibold text-emerald-700">Kembalian</span>
                                <span class="text-sm font-bold text-emerald-700">{{ rupiah($this->change()) }}</span>
                            </div>
                        @endif
                    </div>

                    @if ($errors->hasAny(['customerId', 'deliveryAddress', 'quantities', 'paidAmount', 'checkout']))
                        <div class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-[12px] text-rose-700">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <button type="button" wire:click="openCheckout" class="btn-primary w-full"
                        @disabled($total <= 0)>
                        <x-icon name="printer" class="size-4" />
                        Simpan Transaksi &amp; Lihat Nota
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Confirmation modal --}}
    <x-modal name="showCheckoutModal" title="Konfirmasi Pembayaran">
        <div class="space-y-3">
            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-500">Total tagihan</span>
                <span class="font-bold text-slate-900">{{ rupiah($total) }}</span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-500">Metode</span>
                <span class="font-semibold">{{ \App\Enums\PaymentMethod::from($paymentMethod)->label() }}</span>
            </div>
            @if ($paymentMethod === 'CASH')
                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-500">Uang diterima</span>
                    <span class="font-semibold">{{ rupiah((float) ($paidAmount !== '' ? $paidAmount : $total)) }}</span>
                </div>
                <div class="flex items-center justify-between rounded-lg bg-emerald-50 px-3 py-2 text-sm">
                    <span class="font-semibold text-emerald-700">Kembalian</span>
                    <span class="font-bold text-emerald-700">{{ rupiah($this->change()) }}</span>
                </div>
            @endif
            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-500">Tipe pesanan</span>
                <span class="font-semibold">{{ \App\Enums\OrderType::from($orderType)->label() }}</span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-500">Pelanggan</span>
                <span class="font-semibold">
                    {{ $customerId ? ($customers->firstWhere('customer_id', $customerId)?->customer_name ?? '-') : 'Walk-in' }}
                </span>
            </div>

            <p class="rounded-lg bg-slate-50 px-3 py-2 text-[12px] text-slate-500">
                Nota langsung ditandai <strong>Lunas</strong> dan jurnal pemasukan dibuat dalam transaksi database yang sama.
            </p>
        </div>

        <x-slot:footer>
            <button type="button" class="btn-secondary" wire:click="$set('showCheckoutModal', false)">Batal</button>
            <button type="button" class="btn-primary" wire:click="checkout" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="checkout">Ya, Simpan Nota</span>
                <span wire:loading wire:target="checkout">Menyimpan…</span>
            </button>
        </x-slot:footer>
    </x-modal>
</div>
