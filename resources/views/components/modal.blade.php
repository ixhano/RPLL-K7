@props([
    'name' => 'modal',
    'title' => null,
    'maxWidth' => 'max-w-lg',
])

<div x-data="{ open: @entangle($name) }" x-cloak>
    <div x-show="open" x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/40 p-4 sm:items-center"
        @keydown.escape.window="open = false" role="dialog" aria-modal="true">
        <div x-show="open" x-transition class="w-full {{ $maxWidth }} overflow-hidden rounded-2xl bg-white shadow-xl"
            @click.outside="open = false">
            @if ($title)
                <div class="flex items-center justify-between border-b border-hairline px-5 py-4">
                    <h3 class="text-base font-bold text-slate-900">{{ $title }}</h3>
                    <button type="button" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        @click="open = false" aria-label="Tutup">
                        <x-icon name="x" class="size-5" />
                    </button>
                </div>
            @endif

            <div class="max-h-[70vh] overflow-y-auto px-5 py-4">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="flex items-center justify-end gap-2 border-t border-hairline bg-slate-50 px-5 py-3">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
