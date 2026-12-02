<?php

namespace App\Livewire;

use App\Enums\DeliveryStatus;
use App\Enums\JournalType;
use App\Enums\ValidationStatus;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\DeliveryReceipt;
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

        $todaySalesStats = SalesOrder::query()
            ->paid()
            ->whereDate('order_date', $today)
            ->selectRaw('COALESCE(SUM(total_amount), 0) as total, COUNT(*) as cnt')
            ->first();

        $salesToday = (float) ($todaySalesStats?->total ?? 0);
        $paidOrdersToday = (int) ($todaySalesStats?->cnt ?? 0);

        $salesYesterday = (float) SalesOrder::query()
            ->paid()
            ->whereDate('order_date', now()->subDay()->toDateString())
            ->sum('total_amount');

        $salesTrend = $salesYesterday > 0
            ? round((($salesToday - $salesYesterday) / $salesYesterday) * 100, 1)
            : null;

        $gallonTotals = GallonLedgerEntry::query()
            ->selectRaw('COALESCE(SUM(qty_delivered), 0) as delivered, COALESCE(SUM(qty_returned), 0) as returned')
            ->first();

        $gallonsOut = (int) (($gallonTotals?->delivered ?? 0) - ($gallonTotals?->returned ?? 0));

        $customersWithGallons = Customer::query()
            ->whereHas('ledgerEntries')
            ->count();

        $ocrReview = DeliveryReceipt::query()
            ->where('validation_status', ValidationStatus::NEEDS_REVIEW)
            ->count();

        $cashStats = FinancialJournal::query()
            ->whereDate('journal_date', $today)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN journal_type = ? THEN amount ELSE 0 END), 0) as income, '.
                'COALESCE(SUM(CASE WHEN journal_type = ? THEN amount ELSE 0 END), 0) as expense',
                [JournalType::INCOME->value, JournalType::EXPENSE->value]
            )
            ->first();

        $incomeToday = (float) ($cashStats?->income ?? 0);
        $expenseToday = (float) ($cashStats?->expense ?? 0);
        $netCashToday = $incomeToday - $expenseToday;

        $startDate = now()->subDays(6)->startOfDay();
        $dailySalesRows = SalesOrder::query()
            ->paid()
            ->where('order_date', '>=', $startDate)
            ->selectRaw('DATE(order_date) as day, COALESCE(SUM(total_amount), 0) as total, COUNT(*) as orders')
            ->groupByRaw('DATE(order_date)')
            ->get()
            ->keyBy('day');

        $weeklySales = collect(range(6, 0))->map(function (int $daysAgo) use ($dailySalesRows) {
            $date = now()->subDays($daysAgo);
            $row = $dailySalesRows->get($date->toDateString());

            return [
                'label' => $date->translatedFormat('D'),
                'date' => $date->translatedFormat('d M'),
                'total' => (float) ($row?->total ?? 0),
                'orders' => (int) ($row?->orders ?? 0),
                'is_today' => $daysAgo === 0,
            ];
        });

        $weeklyMax = max(1.0, (float) $weeklySales->max('total'));
        $weeklyTotal = (float) $weeklySales->sum('total');

        $activeDeliveries = Delivery::query()
            ->with(['order.customer', 'route.driver', 'receipts'])
            ->whereIn('delivery_status', [DeliveryStatus::ASSIGNED, DeliveryStatus::DELIVERED])
            ->orderByDesc('delivery_id')
            ->limit(5)
            ->get();

        $criticalItemsQuery = SupplyItem::query()
            ->active()
            ->belowReorderPoint();

        $criticalItemsCount = (clone $criticalItemsQuery)->count();

        $criticalItems = $criticalItemsQuery
            ->with('supplier')
            ->orderBy('stock_qty')
            ->limit(4)
            ->get();

        return view('livewire.dashboard', [
            'salesToday' => $salesToday,
            'salesTrend' => $salesTrend,
            'paidOrdersToday' => $paidOrdersToday,
            'gallonsOut' => $gallonsOut,
            'customersWithGallons' => $customersWithGallons,
            'ocrReview' => $ocrReview,
            'incomeToday' => $incomeToday,
            'expenseToday' => $expenseToday,
            'netCashToday' => $netCashToday,
            'weeklySales' => $weeklySales,
            'weeklyMax' => $weeklyMax,
            'weeklyTotal' => $weeklyTotal,
            'activeDeliveries' => $activeDeliveries,
            'criticalItems' => $criticalItems,
            'criticalItemsCount' => $criticalItemsCount,
        ]);
    }
}
