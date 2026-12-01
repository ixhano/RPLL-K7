<?php

namespace App\Domain\Finance;

use App\Domain\Support\DomainException;
use App\Enums\JournalType;
use App\Models\DefectReport;
use App\Models\FinancialJournal;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PostJournal
{
    /**
     * Buat satu entri jurnal untuk tepat satu sumber bisnis.
     * Unique constraint pada setiap kolom sumber mencegah jurnal ganda.
     */
    public function handle(
        JournalType $type,
        float $amount,
        string $description,
        ?Carbon $date = null,
        ?SalesOrder $salesOrder = null,
        ?PurchaseOrder $purchaseOrder = null,
        ?DefectReport $defectReport = null,
    ): FinancialJournal {
        $sources = array_filter([$salesOrder, $purchaseOrder, $defectReport]);

        if (count($sources) !== 1) {
            throw new DomainException(
                'Jurnal harus berasal dari tepat satu sumber transaksi (order, PO, atau laporan kerusakan).'
            );
        }

        return DB::transaction(function () use ($type, $amount, $description, $date, $salesOrder, $purchaseOrder, $defectReport) {
            $attributes = [
                'journal_date' => $date ?? now(),
                'journal_type' => $type,
                'amount' => $amount,
                'description' => $description,
                'sales_order_id' => $salesOrder?->order_id,
                'purchase_order_id' => $purchaseOrder?->po_id,
                'defect_report_id' => $defectReport?->defect_id,
            ];

            $key = match (true) {
                $salesOrder !== null => ['sales_order_id' => $salesOrder->order_id],
                $purchaseOrder !== null => ['purchase_order_id' => $purchaseOrder->po_id],
                default => ['defect_report_id' => $defectReport->defect_id],
            };

            return FinancialJournal::updateOrCreate($key, $attributes);
        });
    }
}
