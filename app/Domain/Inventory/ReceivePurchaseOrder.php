<?php

namespace App\Domain\Inventory;

use App\Domain\Finance\PostJournal;
use App\Domain\Support\AuditLogger;
use App\Domain\Support\DomainException;
use App\Enums\JournalType;
use App\Enums\PurchaseOrderStatus;
use App\Models\Employee;
use App\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;

class ReceivePurchaseOrder
{
    public function __construct(private readonly PostJournal $postJournal) {}

    /**
     * Catat penerimaan barang. Stok bertambah sebesar qty diterima x pack_size snapshot.
     * Jurnal pengeluaran hanya dibuat saat barang diterima, bukan saat PO dibuat.
     *
     * @param  array<int, int>  $receivedQuantities  [po_line_id => jumlah kemasan diterima sekarang]
     */
    public function handle(PurchaseOrder $purchaseOrder, array $receivedQuantities, Employee $admin): PurchaseOrder
    {
        if ($purchaseOrder->po_status === PurchaseOrderStatus::CANCELLED) {
            throw new DomainException('PO yang dibatalkan tidak dapat diterima.');
        }

        return DB::transaction(function () use ($purchaseOrder, $receivedQuantities) {
            /** @var PurchaseOrder $po */
            $po = PurchaseOrder::query()->whereKey($purchaseOrder->getKey())->lockForUpdate()->firstOrFail();
            $po->load('lines.item');

            $receivedAny = false;

            foreach ($po->lines as $line) {
                $incoming = (int) ($receivedQuantities[$line->id] ?? 0);

                if ($incoming <= 0) {
                    continue;
                }

                $remaining = $line->qty_ordered - $line->qty_received;

                if ($incoming > $remaining) {
                    throw new DomainException(
                        "Jumlah diterima untuk {$line->item->item_name} melebihi sisa pesanan ({$remaining} kemasan)."
                    );
                }

                $line->qty_received += $incoming;
                $line->save();

                // Stok dasar memakai satuan barang, bukan jumlah kemasan.
                $line->item->increment('stock_qty', $incoming * $line->pack_size_snapshot);

                $receivedAny = true;
            }

            if (! $receivedAny) {
                throw new DomainException('Tidak ada jumlah penerimaan yang diisi.');
            }

            $po->refresh()->load('lines');

            $allReceived = $po->lines->every(fn ($line) => $line->qty_received >= $line->qty_ordered);

            $po->fill([
                'po_status' => $allReceived
                    ? PurchaseOrderStatus::RECEIVED
                    : PurchaseOrderStatus::PARTIALLY_RECEIVED,
                'received_date' => $allReceived ? now() : $po->received_date,
            ])->save();

            $receivedValue = (float) $po->lines->sum(
                fn ($line) => (float) $line->qty_received * (float) $line->pack_price
            );

            if ($receivedValue > 0) {
                $this->postJournal->handle(
                    type: JournalType::EXPENSE,
                    amount: $receivedValue,
                    description: 'Penerimaan barang '.$po->po_no,
                    date: now(),
                    purchaseOrder: $po,
                );
            }

            AuditLogger::log(
                action: 'RECEIVE_PO',
                entityType: 'PurchaseOrder',
                entityId: $po->po_id,
                new: ['po_status' => $po->po_status->value, 'received_value' => $receivedValue],
                description: 'Penerimaan barang untuk '.$po->po_no,
            );

            return $po->refresh()->load('lines.item', 'supplier');
        });
    }
}
