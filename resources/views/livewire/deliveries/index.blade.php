<div class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <span class="badge-info">Logistik</span>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900">Pengiriman &amp; Validasi Struk</h1>
            <p class="muted mt-0.5">
                Driver melapor via WhatsApp; Admin memasukkan jumlah aktual dan mengunggah foto struk.
            </p>
        </div>
        <button type="button" wire:click="openSchedule" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Jadwalkan Pengantaran
        </button>
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    {{-- Tabs --}}
    <div class="flex flex-wrap items-center gap-2">
        @foreach (['all' => 'Semua Pengiriman', 'pending' => 'Menunggu Laporan', 'review' => 'Antrean Review OCR'] as $key => $label)
            <button type="button" wire:click="setTab('{{ $key }}')"
                @class([
                    'inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-[13px] font-semibold transition',
                    'bg-brand-600 text-white' => $tab === $key,
                    'bg-white text-slate-600 ring-1 ring-hairline hover:bg-slate-50' => $tab !== $key,
                ])>
                {{ $label }}
                <span @class([
                    'rounded-full px-1.5 py-0.5 text-[10px] font-bold',
                    'bg-white/25 text-white' => $tab === $key,
                    'bg-slate-100 text-slate-600' => $tab !== $key,
                ])>{{ $counts[$key] }}</span>
            </button>
        @endforeach
    </div>

    <div class="grid gap-5 xl:grid-cols-5">
        {{-- Delivery list --}}
        <div class="card xl:col-span-2">
            <div class="border-b border-hairline px-5 py-3.5">
                <h2 class="section-title">Daftar Pengantaran</h2>
            </div>

            @if ($deliveries->isEmpty())
                <x-empty-state title="Tidak ada pengantaran" description="Jadwalkan nota delivery dari tombol di atas." icon="truck" />
            @else
                <ul class="divide-y divide-hairline">
                    @foreach ($deliveries as $delivery)
                        @php $latest = $delivery->receipts->sortByDesc('receipt_id')->first(); @endphp
                        <li>
                            <button type="button" wire:click="selectDelivery({{ $delivery->delivery_id }})"
                                @class([
                                    'flex w-full items-start gap-3 px-5 py-3.5 text-left transition',
                                    'bg-brand-50/60' => $selectedDeliveryId === $delivery->delivery_id,
                                    'hover:bg-slate-50' => $selectedDeliveryId !== $delivery->delivery_id,
                                ])>
                                <span class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                                    <x-icon name="truck" class="size-4.5" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <p class="text-[13px] font-bold text-slate-900">
                                            DLV-{{ str_pad((string) $delivery->delivery_id, 3, '0', STR_PAD_LEFT) }}
                                        </p>
                                        <x-badge :tone="$delivery->delivery_status->tone()">{{ $delivery->delivery_status->label() }}</x-badge>
                                    </div>
                                    <p class="mt-0.5 truncate text-[12px] text-slate-500">
                                        {{ $delivery->order?->customer?->customer_name ?? 'Walk-in' }} ·
                                        {{ $delivery->route?->driver?->employee_name ?? '-' }}
                                    </p>
                                    <p class="truncate text-[11px] text-slate-400">
                                        {{ $delivery->order?->delivery_address ?? '-' }}
                                    </p>
                                    @if ($latest)
                                        <div class="mt-1.5">
                                            <x-badge :tone="$latest->validation_status->tone()">
                                                Struk: {{ $latest->validation_status->label() }}
                                            </x-badge>
                                        </div>
                                    @endif
                                </div>
                                <x-icon name="chevron-right" class="mt-2 size-4 shrink-0 text-slate-300" />
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Detail --}}
        <div class="xl:col-span-3">
            @if (! $selected)
                <div class="card">
                    <x-empty-state title="Pilih pengantaran"
                        description="Klik salah satu pengantaran di kiri untuk mengisi laporan aktual dan memeriksa struk." icon="document" />
                </div>
            @else
                <div class="space-y-5">
                    {{-- Header --}}
                    <div class="card card-pad">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h2 class="text-lg font-bold text-slate-900">
                                        DLV-{{ str_pad((string) $selected->delivery_id, 3, '0', STR_PAD_LEFT) }}
                                    </h2>
                                    <x-badge :tone="$selected->delivery_status->tone()">{{ $selected->delivery_status->label() }}</x-badge>
                                    @if ($selected->ledgerEntry)
                                        <span class="badge-success">Buku besar tercatat</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-[13px] text-slate-500">
                                    {{ $selected->order?->customer?->customer_name ?? 'Walk-in' }} ·
                                    Driver {{ $selected->route?->driver?->employee_name ?? '-' }}
                                </p>
                                <p class="text-[12px] text-slate-400">{{ $selected->order?->delivery_address ?? '-' }}</p>
                            </div>
                            <div class="text-right">
                                <p class="stat-label">Total Nota</p>
                                <p class="text-lg font-bold text-slate-900">{{ rupiah($selected->order?->total_amount) }}</p>
                                <p class="text-[11px] text-slate-400">{{ $selected->order?->invoice_no }}</p>
                            </div>
                        </div>
                    </div>

                    {{-- Field report --}}
                    <div class="card">
                        <div class="border-b border-hairline px-5 py-3.5">
                            <h3 class="section-title">Laporan Aktual dari Driver</h3>
                            <p class="muted mt-0.5">Jumlah yang benar-benar diserahkan, bukan rencana pada nota</p>
                        </div>

                        <div class="space-y-4 px-5 py-4">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="field-label">Status Pengantaran</label>
                                    <select wire:model.live="reportStatus" class="field">
                                        @foreach (\App\Enums\DeliveryStatus::options() as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('reportStatus') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="field-label">Dilaporkan Melalui</label>
                                    <select wire:model="reportVia" class="field">
                                        <option value="WHATSAPP">WhatsApp</option>
                                        <option value="TELEPON">Telepon</option>
                                        <option value="LANGSUNG">Laporan Langsung</option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="field-label">Galon Diserahkan (aktual)</label>
                                    <input type="number" min="0" wire:model="qtyDelivered" class="field" placeholder="0">
                                    @error('qtyDelivered') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="field-label">Galon Kosong Kembali</label>
                                    <input type="number" min="0" wire:model="qtyReturned" class="field" placeholder="0">
                                    @error('qtyReturned') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div>
                                <label class="field-label">Catatan Pengantaran</label>
                                <textarea wire:model="reportNotes" rows="2" class="field"
                                    placeholder="Contoh: 1 galon lama retak di leher saat diturunkan"></textarea>
                            </div>

                            @if ($selected->order?->customer_id === null && $reportStatus === 'DELIVERED')
                                <p class="rounded-lg bg-amber-50 px-3 py-2 text-[12px] text-amber-700">
                                    Nota ini tidak memiliki pelanggan terdaftar, sehingga buku besar galon tidak dibuat otomatis.
                                </p>
                            @endif

                            @if ($selected->ledgerEntry)
                                <div class="rounded-lg bg-emerald-50 px-3 py-2 text-[12px] text-emerald-800">
                                    Entri buku besar sudah ada:
                                    <strong>{{ $selected->ledgerEntry->qty_delivered }}</strong> diserahkan,
                                    <strong>{{ $selected->ledgerEntry->qty_returned }}</strong> kembali.
                                    Satu pengantaran hanya boleh memiliki satu entri.
                                </div>
                            @endif

                            <button type="button" wire:click="saveReport" class="btn-primary" wire:loading.attr="disabled">
                                <x-icon name="check" class="size-4" />
                                <span wire:loading.remove wire:target="saveReport">Simpan Laporan</span>
                                <span wire:loading wire:target="saveReport">Menyimpan…</span>
                            </button>
                        </div>
                    </div>

                    {{-- Receipts --}}
                    <div class="card">
                        <div class="border-b border-hairline px-5 py-3.5">
                            <h3 class="section-title">Bukti Struk &amp; Pemeriksaan</h3>
                            <p class="muted mt-0.5">
                                Status pengiriman terpisah dari status struk. Foto disimpan pada penyimpanan privat.
                            </p>
                        </div>

                        <div class="space-y-4 px-5 py-4">
                            <div class="rounded-xl border border-dashed border-hairline bg-slate-50 p-4">
                                <label class="field-label">Unggah Foto Struk</label>
                                <input type="file" wire:model="photo" accept="image/*"
                                    class="block w-full text-[12px] text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-2 file:text-[12px] file:font-semibold file:text-white">
                                @error('photo') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                                <div wire:loading wire:target="photo" class="mt-2 text-[12px] text-slate-500">Mengunggah…</div>
                                <button type="button" wire:click="uploadReceipt" class="btn-secondary btn-sm mt-3"
                                    wire:loading.attr="disabled">
                                    <x-icon name="upload" class="size-3.5" />
                                    Simpan Foto
                                </button>
                            </div>

                            @forelse ($selected->receipts->sortByDesc('receipt_id') as $receipt)
                                <div class="rounded-xl border border-hairline p-4">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="flex items-start gap-3">
                                            @if ($receipt->photo_path)
                                                <a href="{{ route('receipts.photo', $receipt->receipt_id) }}" target="_blank"
                                                    class="block size-16 overflow-hidden rounded-lg border border-hairline">
                                                    <img src="{{ route('receipts.photo', $receipt->receipt_id) }}"
                                                        alt="Foto struk {{ $receipt->receipt_id }}"
                                                        class="size-16 object-cover">
                                                </a>
                                            @endif
                                            <div>
                                                <p class="text-[13px] font-semibold text-slate-800">
                                                    Struk #{{ $receipt->receipt_id }}
                                                </p>
                                                <p class="text-[11px] text-slate-500">
                                                    {{ $receipt->uploaded_at ? tanggal_id($receipt->uploaded_at, true) : 'Belum diunggah' }}
                                                </p>
                                                <div class="mt-1 flex flex-wrap gap-1.5">
                                                    <x-badge :tone="$receipt->upload_status->tone()">{{ $receipt->upload_status->label() }}</x-badge>
                                                    <x-badge :tone="$receipt->validation_status->tone()">{{ $receipt->validation_status->label() }}</x-badge>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="text-right text-[12px]">
                                            <p class="text-slate-500">Total nota</p>
                                            <p class="font-semibold text-slate-800">{{ rupiah($selected->order?->total_amount) }}</p>
                                            @if ($receipt->extracted_total !== null)
                                                <p class="mt-1 text-slate-500">Hasil baca</p>
                                                <p class="font-semibold {{ abs((float) $receipt->difference()) < 0.01 ? 'text-emerald-600' : 'text-rose-600' }}">
                                                    {{ rupiah($receipt->extracted_total) }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($receipt->validation_note)
                                        <p class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-[12px] text-slate-600">
                                            {{ $receipt->validation_note }}
                                        </p>
                                    @endif

                                    @if (in_array($receipt->validation_status, [\App\Enums\ValidationStatus::PENDING, \App\Enums\ValidationStatus::PROCESSING], true))
                                        <div class="mt-3 rounded-lg bg-amber-50 p-3">
                                            <p class="text-[11px] font-semibold text-amber-800">
                                                Pemeriksaan baseline (EasyOCR belum terpasang)
                                            </p>
                                            <div class="mt-2 flex flex-wrap items-end gap-2">
                                                <div class="flex-1">
                                                    <input type="number" step="0.01" wire:model="ocrTotal"
                                                        class="field" placeholder="Total pada struk">
                                                    @error('ocrTotal') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                                                </div>
                                                <button type="button" wire:click="runBaselineCheck({{ $receipt->receipt_id }})"
                                                    class="btn-primary btn-sm">
                                                    Jalankan Pemeriksaan
                                                </button>
                                            </div>
                                        </div>
                                    @endif

                                    @if (in_array($receipt->validation_status, [\App\Enums\ValidationStatus::MATCHED, \App\Enums\ValidationStatus::NEEDS_REVIEW], true))
                                        <div class="mt-3 flex flex-wrap items-end gap-2 border-t border-hairline pt-3">
                                            <div class="flex-1">
                                                <input type="text" wire:model="validationNote" class="field"
                                                    placeholder="Catatan validasi (opsional)">
                                            </div>
                                            <button type="button" wire:click="approveReceipt({{ $receipt->receipt_id }})"
                                                class="btn-primary btn-sm">Setujui</button>
                                            <button type="button" wire:click="rejectReceipt({{ $receipt->receipt_id }})"
                                                class="btn-secondary btn-sm">Tolak</button>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <p class="py-3 text-center text-[13px] text-slate-400">Belum ada foto struk untuk pengantaran ini.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Schedule modal --}}
    <x-modal name="showScheduleModal" title="Jadwalkan Pengantaran">
        <div class="space-y-4">
            <div>
                <label class="field-label">Nota Delivery</label>
                <select wire:model="scheduleOrderId" class="field">
                    <option value="">Pilih nota…</option>
                    @foreach ($deliveryOrders as $order)
                        <option value="{{ $order->order_id }}">
                            {{ $order->invoice_no }} — {{ $order->customer?->customer_name ?? 'Walk-in' }}
                            ({{ rupiah($order->total_amount) }})
                        </option>
                    @endforeach
                </select>
                @error('scheduleOrderId') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                @if ($deliveryOrders->isEmpty())
                    <p class="mt-1.5 text-[12px] text-amber-600">
                        Tidak ada nota delivery yang menunggu pengiriman. Buat nota antar dari Smart POS.
                    </p>
                @endif
            </div>

            <div>
                <label class="field-label">Driver</label>
                <select wire:model="scheduleDriverId" class="field">
                    <option value="">Pilih driver…</option>
                    @foreach ($drivers as $driver)
                        <option value="{{ $driver->employee_id }}">{{ $driver->employee_name }}</option>
                    @endforeach
                </select>
                @error('scheduleDriverId') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label">Tanggal Rute</label>
                    <input type="date" wire:model="scheduleDate" class="field">
                    @error('scheduleDate') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label">Nama Rute</label>
                    <input type="text" wire:model="scheduleName" class="field" placeholder="Rute Timur">
                    @error('scheduleName') <p class="mt-1.5 text-[12px] text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <x-slot:footer>
            <button type="button" class="btn-secondary" wire:click="$set('showScheduleModal', false)">Batal</button>
            <button type="button" class="btn-primary" wire:click="schedule">Simpan</button>
        </x-slot:footer>
    </x-modal>
</div>
