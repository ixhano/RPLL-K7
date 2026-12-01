<?php

use App\Enums\DeliveryStatus;
use App\Enums\ValidationStatus;
use App\Models\Delivery;
use App\Models\DeliveryReceipt;

$receiptReviewCount = fn () => DeliveryReceipt::query()
    ->whereIn('validation_status', [ValidationStatus::NEEDS_REVIEW])
    ->count();

$pendingDeliveryCount = fn () => Delivery::query()
    ->where('delivery_status', DeliveryStatus::ASSIGNED)
    ->count();

return [
    'items' => [
        [
            'label' => 'Dashboard',
            'route' => 'dashboard',
            'icon' => 'home',
        ],
        [
            'label' => 'Smart POS',
            'route' => 'pos.index',
            'icon' => 'calculator',
            'active' => 'pos.*',
        ],
        [
            'label' => 'Pengiriman & Validasi Struk',
            'route' => 'deliveries.index',
            'icon' => 'truck',
            'active' => 'deliveries.*',
            'badge' => $receiptReviewCount,
        ],
        [
            'label' => 'Buku Besar Galon',
            'route' => 'gallons.index',
            'icon' => 'droplet',
            'active' => 'gallons.*',
        ],
        [
            'label' => 'Persediaan & Restock',
            'route' => 'inventory.index',
            'icon' => 'cube',
            'active' => 'inventory.*',
        ],
        [
            'label' => 'Laporan Keuangan',
            'route' => 'finance.index',
            'icon' => 'chart-bar',
            'active' => 'finance.*',
        ],
        [
            'label' => 'Master Data',
            'route' => 'master-data.index',
            'icon' => 'squares',
            'active' => 'master-data.*',
        ],
        [
            'label' => 'Audit Log',
            'route' => 'audit.index',
            'icon' => 'clock',
            'active' => 'audit.*',
        ],
    ],
];
