@props([
    'title' => 'Belum ada data',
    'description' => null,
    'icon' => 'document',
])

<div class="flex flex-col items-center justify-center gap-3 px-6 py-12 text-center">
    <span class="flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
        <x-icon :name="$icon" class="size-6" />
    </span>
    <div>
        <p class="text-sm font-semibold text-slate-700">{{ $title }}</p>
        @if ($description)
            <p class="mt-1 text-sm text-slate-500">{{ $description }}</p>
        @endif
    </div>
    @isset($action)
        <div class="mt-1">{{ $action }}</div>
    @endisset
</div>
