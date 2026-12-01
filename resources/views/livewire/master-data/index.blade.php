<div class="space-y-5">
    <div>
        <span class="badge-info">Pusat Konfigurasi Operasional</span>
        <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900">Master Data</h1>
        <p class="muted mt-0.5">Kelola pelanggan, produk, pegawai, supplier, dan barang operasional.</p>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach ([
            'customers' => 'Pelanggan',
            'products' => 'Produk & Harga',
            'employees' => 'Pegawai & Akun',
            'suppliers' => 'Supplier',
            'supply-items' => 'Barang Operasional',
        ] as $key => $label)
            <button type="button" wire:click="setTab('{{ $key }}')"
                @class([
                    'rounded-xl px-3.5 py-2 text-[13px] font-semibold transition',
                    'bg-brand-600 text-white' => $tab === $key,
                    'bg-white text-slate-600 ring-1 ring-hairline hover:bg-slate-50' => $tab !== $key,
                ])>{{ $label }}</button>
        @endforeach
    </div>

    <div>
        @switch($tab)
            @case('customers')
                <livewire:master-data.customers />
                @break
            @case('products')
                <livewire:master-data.products />
                @break
            @case('employees')
                <livewire:master-data.employees />
                @break
            @case('suppliers')
                <livewire:master-data.suppliers />
                @break
            @case('supply-items')
                <livewire:master-data.supply-items />
                @break
        @endswitch
    </div>
</div>
