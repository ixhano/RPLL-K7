<div class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <span class="badge-info">Pengadaan</span>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900">Persediaan &amp; Restock</h1>
            <p class="muted mt-0.5">
                Stok disimpan dalam satuan dasar. Jumlah PO memakai kemasan, dan stok naik saat barang diterima.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="generateRecommendations" wire:loading.attr="disabled" wire:target="generateRecommendations" class="btn-secondary">
                <x-icon name="sparkles" class="size-4" />
                Hitung Rekomendasi
            </button>
            <button type="button" wire:click="openPoModal" class="btn-primary">
                <x-icon name="plus" class="size-4" />
                Buat Purchase Order
            </button>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="flex flex-wrap items-center gap-2">
        @foreach (['stock' => 'Stok Barang', 'restock' => 'Rekomendasi Restock', 'po' => 'Purchase Order'] as $key => $label)
            <button type="button" wire:click="setTab('{{ $key }}')"
                @class([
                    'rounded-xl px-3.5 py-2 text-[13px] font-semibold transition',
                    'bg-brand-600 text-white' => $tab === $key,
                    'bg-white text-slate-600 ring-1 ring-hairline hover:bg-slate-50' => $tab !== $key,
                ])>{{ $label }}</button>
        @endforeach

        @if ($criticalCount > 0)
            <span class="badge-danger ml-auto">{{ $criticalCount }} barang di bawah reorder point</span>
        @endif
    </div>

    @if ($tab === 'stock')
        <div class="card">
            <div class="border-b border-hairline px-5 py-3.5">
                <h2 class="section-title">Barang Operasional</h2>
                <p class="muted mt-0.5">Stok dan batas restock dihitung dalam satuan dasar; ukuran kemasan hanya dipakai saat memesan.</p>
            </div>

            @if ($items->isEmpty())
                <x-empty-state title="Belum ada barang operasional"
                    description="Tambahkan barang pada menu Master Data terlebih dahulu." icon="cube" />
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th>Kategori</th>
                                <th>Supplier</th>
                                <th class="text-center" title="Jumlah satuan dasar dalam satu kemasan pembelian">Isi per kemasan</th>
                                <th class="text-center" title="Jumlah barang yang tersedia sekarang dalam satuan dasar">Stok saat ini</th>
                                <th class="text-center" title="Batas minimum dalam satuan dasar">Batas restock</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $item)
                                <tr>
                                    <td>
                                        <p class="font-semibold text-slate-800">{{ $item->item_name }}</p>
                                        <p class="text-[11px] text-slate-500">{{ rupiah($item->unit_cost) }} / {{ $item->baseUnitLabel() }}</p>
                                    </td>
                                    <td class="text-[12px]">{{ $item->item_category }}</td>
                                    <td class="text-[12px]">{{ $item->supplier?->supplier_name ?? '-' }}</td>
                                    <td class="text-center">1 kemasan = {{ angka($item->pack_size) }} {{ $item->baseUnitLabel() }}</td>
                                    <td class="text-center font-semibold">{{ angka($item->stock_qty) }} {{ $item->baseUnitLabel() }}</td>
                                    <td class="text-center text-slate-500">{{ angka($item->reorder_point) }} {{ $item->baseUnitLabel() }}</td>
                                    <td>
                                        @if ($item->isCritical())
                                            <span class="badge-danger">Perlu Restock</span>
                                        @else
                                            <span class="badge-success">Aman</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    @if ($tab === 'restock')
        <div class="card">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-hairline px-5 py-3.5">
                <div>
                    <h2 class="section-title">Rekomendasi Restock</h2>
                    <p class="muted mt-0.5">
                        Hanya barang yang perlu dipesan yang ditampilkan. Klik hitung lagi untuk memperbarui hasil yang sama; jumlah 0 tidak ditampilkan.
                    </p>
                </div>
                <span class="badge-warning">Label: baseline</span>
            </div>

            @if ($recommendations->isEmpty())
                <x-empty-state title="Belum ada rekomendasi"
                    description="Belum ada barang yang perlu dipesan. Hitung rekomendasi untuk memeriksa kembali kebutuhan stok." icon="sparkles" />
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th class="text-center">Prediksi 30 Hari (satuan dasar)</th>
                                <th class="text-center">Stok (satuan dasar)</th>
                                <th class="text-center">Rekomendasi Kemasan</th>
                                <th>Model</th>
                                <th>Status</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recommendations as $rec)
                                @php
                                    $packSize = max(1, (int) ($rec->item?->pack_size ?? 1));
                                    $recommendedUnits = $rec->recommended_packs * $packSize;
                                @endphp
                                <tr>
                                    <td>
                                        <p class="font-medium text-slate-800">{{ $rec->item?->item_name ?? '-' }}</p>
                                        <p class="text-[11px] text-slate-500">1 kemasan = {{ angka($packSize) }} {{ $rec->item?->baseUnitLabel() ?? 'unit' }}</p>
                                    </td>
                                    <td class="text-center">{{ angka($rec->predicted_demand_30d) }} {{ $rec->item?->baseUnitLabel() ?? 'unit' }}</td>
                                    <td class="text-center">{{ angka($rec->item?->stock_qty ?? 0) }} {{ $rec->item?->baseUnitLabel() ?? 'unit' }}</td>
                                    <td class="text-center">
                                        <span class="font-bold text-brand-700">+{{ angka($rec->recommended_packs) }} kemasan</span>
                                        <p class="text-[11px] text-slate-500">({{ angka($recommendedUnits) }} {{ $rec->item?->baseUnitLabel() ?? 'unit' }})</p>
                                    </td>
                                    <td class="text-[11px] text-slate-500">{{ $rec->model_version }}</td>
                                    <td><x-badge :tone="$rec->recommendation_status->tone()">{{ $rec->recommendation_status->label() }}</x-badge></td>
                                    <td class="text-right">
                                        @if ($rec->recommendation_status === \App\Enums\RestockStatus::PENDING)
                                            <div class="flex justify-end gap-1.5">
                                                <button type="button" wire:click="approveRecommendation({{ $rec->recommendation_id }})"
                                                class="btn-primary btn-sm">Setujui &amp; Siapkan PO</button>
                                                <button type="button" wire:click="rejectRecommendation({{ $rec->recommendation_id }})"
                                                    class="btn-secondary btn-sm">Tolak</button>
                                            </div>
                                        @elseif ($rec->purchaseOrder)
                                            <span class="text-[11px] text-slate-500">{{ $rec->purchaseOrder->po_no }}</span>
                                        @else
                                            <span class="text-[11px] text-slate-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    @if ($tab === 'po')
        <div class="card">
            <div class="border-b border-hairline px-5 py-3.5">
                <h2 class="section-title">Purchase Order</h2>
                <p class="muted mt-0.5">Satu PO untuk satu supplier. Jurnal pengeluaran dibuat saat penerimaan.</p>
            </div>

            @if ($purchaseOrders->isEmpty())
                <x-empty-state title="Belum ada purchase order" description="Buat PO untuk barang operasional yang perlu restock." icon="document" />
            @else
                <div class="divide-y divide-hairline">
                    @foreach ($purchaseOrders as $po)
                        <div class="px-5 py-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <p class="text-[14px] font-bold text-slate-900">{{ $po->po_no }}</p>
                                        <x-badge :tone="$po->po_status->tone()">{{ $po->po_status->label() }}</x-badge>
                                    </div>
                                    <p class="mt-0.5 text-[12px] text-slate-500">
                                        {{ $po->supplier?->supplier_name }} ·
                                        {{ tanggal_id($po->po_date) }} ·
                                        {{ $po->lines->count() }} baris
                                    </p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <div class="text-right">
                                        <p class="text-[11px] text-slate-400">Total PO</p>
                                        <p class="text-[15px] font-bold text-slate-900">{{ rupiah($po->total_amount) }}</p>
                                    </div>
                                    @if (! $po->isFullyReceived() && $po->po_status !== \App\Enums\PurchaseOrderStatus::CANCELLED)
                                        <button type="button" wire:click="openReceive({{ $po->po_id }})"
                                            class="btn-primary btn-sm">
                                            <x-icon name="download" class="size-3.5" />
                                            Terima Barang
                                        </button>
                                    @else
                                        <span class="badge-success">Selesai</span>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-3 overflow-hidden rounded-lg bg-slate-50">
                                <table class="w-full text-[12px]">
                                    <thead>
                                        <tr class="text-left text-[10px] uppercase tracking-wide text-slate-400">
                                            <th class="px-3 py-2">Barang</th>
                                            <th class="px-3 py-2 text-center">Dipesan</th>
                                            <th class="px-3 py-2 text-center">Diterima</th>
                                            <th class="px-3 py-2 text-right">Harga Kemasan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($po->lines as $line)
                                            <tr class="border-t border-white">
                                                <td class="px-3 py-2 font-medium text-slate-700">{{ $line->item?->item_name ?? '-' }}</td>
                                                <td class="px-3 py-2 text-center">{{ $line->qty_ordered }}</td>
                                                <td class="px-3 py-2 text-center font-semibold {{ $line->isFullyReceived() ? 'text-emerald-600' : 'text-slate-700' }}">
                                                    {{ $line->qty_received }}
                                                </td>
                                                <td class="px-3 py-2 text-right">{{ rupiah($line->pack_price) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- Create PO modal --}}
    <x-modal name="showPoModal" title="Buat Purchase Order" maxWidth="max-w-3xl">
        <div class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label">Supplier</label>
                    <select wire:model.live="poSupplierId" class="field" @disabled($sourceRecommendationId)>
                        <option value="">Pilih supplier…</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->supplier_id }}">{{ $supplier->supplier_name }}</option>
                        @endforeach
                    </select>
                    @error('poSupplierId') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label">Perkiraan Tiba</label>
                    <input type="date" wire:model="poExpectedDate" class="field">
                </div>
            </div>

            @if ($sourceRecommendationId && $supplierMessage)
                <div class="space-y-2 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                    <p class="text-[13px] font-semibold text-emerald-900">Pesan WhatsApp untuk supplier</p>
                    <textarea wire:model="supplierMessage" rows="3" class="field bg-white"></textarea>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="btn-secondary btn-sm"
                            x-on:click="navigator.clipboard.writeText($wire.supplierMessage)">Salin pesan</button>
                        @if ($this->supplierWhatsappUrl())
                            <a class="btn-secondary btn-sm" href="{{ $this->supplierWhatsappUrl() }}" target="_blank" rel="noopener">Buka WhatsApp</a>
                        @else
                            <span class="self-center text-[11px] text-slate-500">Nomor supplier belum diisi; pesan tetap bisa disalin.</span>
                        @endif
                    </div>
                    <p class="text-[11px] text-emerald-800">PO disimpan di aplikasi; pesan WhatsApp hanya disiapkan untuk dikirim manual.</p>
                </div>
            @endif

            <div>
                <label class="field-label">Rincian Barang (jumlah kemasan)</label>
                <p class="mb-2 text-[11px] text-slate-500">Qty dipesan dalam kemasan. Harga awal per kemasan dihitung dari biaya satuan dasar × isi kemasan, lalu dapat disesuaikan.</p>
                <div class="overflow-hidden rounded-xl border border-hairline">
                    <table class="w-full text-[13px]">
                        <thead class="bg-slate-50">
                            <tr class="text-left text-[10px] uppercase tracking-wide text-slate-400">
                                <th class="px-3 py-2">Barang</th>
                                <th class="px-3 py-2 text-center">Isi per kemasan</th>
                                <th class="px-3 py-2 text-center">Qty</th>
                                <th class="px-3 py-2 text-right">Harga/Kemasan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($poItems as $item)
                                <tr wire:key="po-item-{{ $item->item_id }}" class="border-t border-hairline">
                                    <td class="px-3 py-2 font-medium text-slate-700">{{ $item->item_name }}</td>
                                    <td class="px-3 py-2 text-center text-slate-500">{{ angka($item->pack_size) }} {{ $item->baseUnitLabel() }} / kemasan</td>
                                    <td class="px-3 py-2">
                                        <input type="number" min="0" wire:model="poLines.{{ $item->item_id }}.qty"
                                            class="field py-1.5 text-center">
                                    </td>
                                    <td class="px-3 py-2">
                                        <input type="number" min="0" step="100"
                                            wire:model="poLines.{{ $item->item_id }}.price"
                                            class="field py-1.5 text-right">
                                    </td>
                                </tr>
                            @endforeach
                            @if (! $poSupplierId)
                                <tr><td colspan="4" class="px-3 py-5 text-center text-slate-500">Pilih supplier untuk melihat barang yang dipasoknya.</td></tr>
                            @elseif ($poItems->isEmpty())
                                <tr><td colspan="4" class="px-3 py-5 text-center text-slate-500">Belum ada barang aktif yang terhubung ke supplier ini.</td></tr>
                            @endif
                        </tbody>
                    </table>
                </div>
                @error('poLines') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="field-label">Catatan</label>
                <textarea wire:model="poNotes" rows="2" class="field"></textarea>
            </div>
        </div>

        <x-slot:footer>
            <button type="button" class="btn-secondary" wire:click="$set('showPoModal', false)">Batal</button>
            <button type="button" class="btn-primary" wire:click="createPo">Simpan PO</button>
        </x-slot:footer>
    </x-modal>

    {{-- Receive PO modal --}}
    <x-modal name="showReceiveModal" title="Penerimaan Barang">
        @php $receivingPo = $receivePoId ? \App\Models\PurchaseOrder::with('lines.item')->find($receivePoId) : null; @endphp

        @if ($receivingPo)
            <div class="space-y-4">
                <p class="text-[13px] text-slate-500">
                    PO <strong>{{ $receivingPo->po_no }}</strong> — {{ $receivingPo->supplier?->supplier_name }}
                </p>

                @error('receiveQuantities')
                    <p class="rounded-lg bg-rose-50 px-3 py-2 text-[12px] text-rose-700">{{ $message }}</p>
                @enderror

                <div class="overflow-hidden rounded-xl border border-hairline">
                    <table class="w-full text-[13px]">
                        <thead class="bg-slate-50">
                            <tr class="text-left text-[10px] uppercase tracking-wide text-slate-400">
                                <th class="px-3 py-2">Barang</th>
                                <th class="px-3 py-2 text-center">Sisa</th>
                                <th class="px-3 py-2 text-center">Diterima Sekarang</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($receivingPo->lines as $line)
                                <tr class="border-t border-hairline">
                                    <td class="px-3 py-2 font-medium text-slate-700">{{ $line->item?->item_name }}</td>
                                    <td class="px-3 py-2 text-center text-slate-500">
                                        {{ $line->qty_ordered - $line->qty_received }}
                                    </td>
                                    <td class="px-3 py-2">
                                        <input type="number" min="0" max="{{ $line->qty_ordered - $line->qty_received }}"
                                            wire:model="receiveQuantities.{{ $line->id }}"
                                            class="field py-1.5 text-center">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="rounded-lg bg-slate-50 px-3 py-2 text-[12px] text-slate-500">
                    Stok bertambah sebesar jumlah kemasan diterima × ukuran kemasan snapshot.
                </p>
            </div>
        @endif

        <x-slot:footer>
            <button type="button" class="btn-secondary" wire:click="$set('showReceiveModal', false)">Batal</button>
            <button type="button" class="btn-primary" wire:click="receivePo">Simpan Penerimaan</button>
        </x-slot:footer>
    </x-modal>
</div>
