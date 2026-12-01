<?php

namespace App\Support;

use App\Enums\DeliveryStatus;
use App\Enums\ValidationStatus;
use App\Models\Delivery;
use App\Models\DeliveryReceipt;

/**
 * Definisi menu sidebar.
 *
 * Sengaja berupa class, bukan file config, karena nilai badge dihitung dari
 * database saat runtime. Closure di dalam config akan menggagalkan
 * `php artisan config:cache` pada deployment produksi.
 */
class Navigation
{
    /**
     * @return array<int, array{label: string, route: string, icon: string, active?: string, badge?: int}>
     */
    public static function items(): array
    {
        return [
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
                'badge' => self::receiptsNeedingReview(),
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
        ];
    }

    /**
     * Jumlah struk yang menunggu keputusan Admin (badge pada menu pengiriman).
     */
    public static function receiptsNeedingReview(): int
    {
        return DeliveryReceipt::query()
            ->where('validation_status', ValidationStatus::NEEDS_REVIEW)
            ->count();
    }

    /**
     * Jumlah pengantaran yang belum dilaporkan driver.
     */
    public static function pendingDeliveries(): int
    {
        return Delivery::query()
            ->where('delivery_status', DeliveryStatus::ASSIGNED)
            ->count();
    }
}
