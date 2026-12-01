@props(['tone' => 'neutral'])

@php
    $map = [
        'success' => 'badge-success',
        'info' => 'badge-info',
        'warning' => 'badge-warning',
        'danger' => 'badge-danger',
        'neutral' => 'badge-neutral',
    ];
@endphp

<span {{ $attributes->class([$map[$tone] ?? 'badge-neutral']) }}>{{ $slot }}</span>
