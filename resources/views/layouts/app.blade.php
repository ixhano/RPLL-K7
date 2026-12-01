<!DOCTYPE html>
<html lang="id">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-canvas">
    <div x-data="{ sidebarOpen: false }" class="min-h-screen">
        {{-- Overlay mobile --}}
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
            class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden"></div>

        {{-- Sidebar --}}
        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-[250px] flex-col border-r border-hairline bg-white transition-transform duration-200 lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            <div class="flex items-center gap-3 border-b border-hairline px-5 py-4">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                    <x-icon name="droplet" class="size-6" />
                </span>
                <div class="leading-tight">
                    <p class="text-[15px] font-bold tracking-tight text-slate-900">Sari Alam</p>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-400">ERP &amp; POS</p>
                </div>
                <button type="button" class="ml-auto rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 lg:hidden"
                    @click="sidebarOpen = false" aria-label="Tutup menu">
                    <x-icon name="x" class="size-5" />
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                <p class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">Menu</p>

                @foreach (config('navigation.items') as $item)
                    <a href="{{ route($item['route']) }}" wire:navigate
                        @class(['nav-link', 'nav-link-active' => request()->routeIs($item['active'] ?? $item['route'])])>
                        <x-icon :name="$item['icon']" class="size-[18px] shrink-0" />
                        <span class="truncate">{{ $item['label'] }}</span>
                        @isset($item['badge'])
                            @if ($item['badge']() > 0)
                                <span
                                    class="ml-auto rounded-full bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-700">
                                    {{ $item['badge']() }}
                                </span>
                            @endif
                        @endisset
                    </a>
                @endforeach
            </nav>

            <div class="border-t border-hairline p-3">
                <div class="flex items-center gap-3 rounded-xl bg-slate-50 px-3 py-2.5">
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-600 text-[13px] font-bold text-white">
                        {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 2)) }}
                    </span>
                    <div class="min-w-0 leading-tight">
                        <p class="truncate text-[13px] font-semibold text-slate-800">{{ auth()->user()->name }}</p>
                        <p class="truncate text-[11px] text-slate-500">Admin · Operasional</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="ml-auto">
                        @csrf
                        <button type="submit" class="rounded-lg p-1.5 text-slate-400 hover:bg-white hover:text-rose-600"
                            title="Keluar" aria-label="Keluar">
                            <x-icon name="logout" class="size-[18px]" />
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Content --}}
        <div class="flex min-h-screen flex-col lg:pl-[250px]">
            <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-hairline bg-white/90 px-4 py-3 backdrop-blur lg:px-6">
                <button type="button" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden"
                    @click="sidebarOpen = true" aria-label="Buka menu">
                    <x-icon name="bars" class="size-5" />
                </button>

                <div class="hidden items-center gap-2 text-[13px] text-slate-500 sm:flex">
                    <x-icon name="droplet" class="size-4 text-brand-500" />
                    <span class="font-semibold text-slate-700">Toko Galon Sari Alam</span>
                </div>

                <div class="ml-auto flex items-center gap-3">
                    <div class="hidden items-center gap-2 rounded-xl border border-hairline px-3 py-1.5 text-[12px] text-slate-500 md:flex">
                        <x-icon name="calendar" class="size-4 text-slate-400" />
                        {{ tanggal_id(now()) }}
                    </div>
                    <div class="flex items-center gap-2 text-[12px]">
                        <span class="hidden font-semibold text-slate-700 sm:inline">Admin · Operasional</span>
                        <span class="flex size-8 items-center justify-center rounded-full bg-brand-600 text-[11px] font-bold text-white">
                            {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 2)) }}
                        </span>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 py-5 lg:px-6 lg:py-6">
                {{ $slot }}
            </main>
        </div>
    </div>
</body>

</html>
