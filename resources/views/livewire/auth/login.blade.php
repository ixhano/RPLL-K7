<div>
    <div class="card overflow-hidden shadow-sm">
        <div class="px-6 pt-8 pb-6 text-center">
            <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-brand-50 text-brand-600">
                <x-icon name="droplet" class="size-7" />
            </span>
            <h1 class="mt-4 text-xl font-bold tracking-tight text-slate-900">Toko Galon Sari Alam</h1>
            <p class="mt-1 text-sm text-slate-500">Sistem Operasional Toko (Admin)</p>

            <div class="mt-5 flex items-center justify-between rounded-xl bg-slate-50 px-3.5 py-2 text-[12px]">
                <span class="flex items-center gap-2 font-semibold text-slate-600">
                    <span class="size-2 rounded-full bg-emerald-500"></span>
                    Terminal POS Admin
                </span>
                <span class="text-slate-400">Server Siap</span>
            </div>
        </div>

        <form wire:submit="login" class="space-y-4 border-t border-hairline px-6 py-6">
            <div>
                <label for="username" class="field-label">Nama Pengguna</label>
                <input id="username" type="text" wire:model="username" autocomplete="username" autofocus
                    class="field @error('username') field-error @enderror" placeholder="admin">
                @error('username')
                    <p class="mt-1.5 text-[12px] font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label for="password" class="field-label">Kata Sandi</label>
                    <span class="mb-1.5 text-[11px] text-slate-400">Standar Akses Toko</span>
                </div>
                <input id="password" type="password" wire:model="password" autocomplete="current-password"
                    class="field @error('password') field-error @enderror" placeholder="••••••••">
                @error('password')
                    <p class="mt-1.5 text-[12px] font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-center gap-2 text-[13px] text-slate-600">
                <input type="checkbox" wire:model="remember" class="size-4 rounded border-slate-300 text-brand-600 focus:ring-brand-200">
                Ingat saya di perangkat ini
            </label>

            <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="login" class="flex items-center gap-2">
                    Masuk ke Sistem
                    <x-icon name="arrow-right" class="size-4" />
                </span>
                <span wire:loading wire:target="login">Memproses…</span>
            </button>
        </form>

        <div class="flex items-center justify-center gap-2 border-t border-hairline bg-slate-50/60 px-6 py-3.5 text-[11px] text-slate-400">
            <x-icon name="shield-check" class="size-3.5" />
            Akses Terenkripsi · Sari Alam v1.0
        </div>
    </div>

    <div class="mt-4 flex items-center justify-between px-1 text-[11px] text-slate-400">
        <span>Unit Depo: Distribusi Pusat</span>
        <span class="flex items-center gap-1.5">
            <span class="size-1.5 rounded-full bg-emerald-500"></span>
            Sistem Terhubung
        </span>
    </div>
</div>
