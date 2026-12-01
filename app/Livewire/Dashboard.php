<?php

namespace App\Livewire;

use App\Enums\DeliveryStatus;
use App\Enums\ValidationStatus;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\DeliveryReceipt;
use App\Models\DeliveryRoute;
use App\Models\FinancialJournal;
use App\Models\GallonLedgerEntry;
use App\Models\SalesOrder;
use App\Models\SupplyItem;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public function render()
    {
        $today = now()->toDateString();

        $salesToday = SalesOrder::query()
            ->paid()
            ->whereDate('order_date', $today)
            ->sum('total_amount');

        $salesYesterday = SalesOrder::query()
            ->paid()
            ->whereDate('order_date', now()->subDay()->toDateString())
            ->sum('total_amount');

        $salesTrend = $salesYesterday > 0
            ? round((($salesToday - $salesYesterday) / $salesYesterday) * 100, 1)
            : null;

        $gallonsOut = (int) GallonLedgerEntry::query()->sum('qty_delivered')
            - (int) GallonLedgerEntry::query()->sum('qty_returned');

        $customersWithGallons = Customer::query()
            ->whereHas('ledgerEntries')
            ->count();

        $pendingDeliveries = Delivery::query()
            ->where('delivery_status', DeliveryStatus::ASSIGNED)
            ->count();

        $activeRoutes = DeliveryRoute::query()
            ->whereDate('route_date', $today)
            ->count();

        $ocrReview = DeliveryReceipt::query()
            ->where('validation_status', ValidationStatus::NEEDS_REVIEW)
            ->count();

        $incomeToday = FinancialJournal::query()->income()->whereDate('journal_date', $today)->sum('amount');
        $expenseToday = FinancialJournal::query()->expense()->whereDate('journal_date', $today)->sum('amount');

        $activeDeliveries = Delivery::query()
            ->with(['order.customer', 'route.driver', 'receipts'])
            ->whereIn('delivery_status', [DeliveryStatus::ASSIGNED, DeliveryStatus::DELIVERED])
            ->orderByDesc('delivery_id')
            ->limit(5)
            ->get();

        $criticalItems = SupplyItem::query()
            ->active()
            ->belowReorderPoint()
            ->with('supplier')
            ->orderBy('stock_qty')
            ->limit(4)
            ->get();

        return view('livewire.dashboard', [
            'salesToday' => $salesToday,
            'salesTrend' => $salesTrend,
            'gallonsOut' => $gallonsOut,
            'customersWithGallons' => $customersWithGallons,
            'pendingDeliveries' => $pendingDeliveries,
            'activeRoutes' => $activeRoutes,
            'ocrReview' => $ocrReview,
            'incomeToday' => $incomeToday,
            'expenseToday' => $expenseToday,
            'activeDeliveries' => $activeDeliveries,
            'criticalItems' => $criticalItems,
            'paidOrdersToday' => SalesOrder::query()->paid()->whereDate('order_date', $today)->count(),
        ]);
    }
}
