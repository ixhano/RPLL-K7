<?php

namespace App\Domain\Delivery;

use App\Domain\Support\AuditLogger;
use App\Domain\Support\DomainException;
use App\Enums\DeliveryStatus;
use App\Models\Delivery;
use App\Models\Employee;
use App\Models\GallonLedgerEntry;
use Illuminate\Support\Facades\DB;

class ConfirmDeliveryReport
{
    /**
     * Simpan laporan aktual dari Driver dan buat entri buku besar galon bila pengantaran berhasil.
     * Setiap Delivery paling banyak menghasilkan satu entri ledger (dijaga unique index + guard di sini).
     */
    public function handle(
        Delivery $delivery,
        DeliveryStatus $status,
        Employee $admin,
        ?int $qtyDelivered = null,
        ?int $qtyReturned = null,
        ?string $reportVia = 'WHATSAPP',
        ?string $notes = null,
    ): Delivery {
        if ($status === DeliveryStatus::DELIVERED && $qtyDelivered === null) {
            throw new DomainException('Jumlah galon aktual yang diserahkan wajib diisi saat menandai terkirim.');
        }

        return DB::transaction(function () use ($delivery, $status, $admin, $qtyDelivered, $qtyReturned, $reportVia, $notes) {
            /** @var Delivery $locked */
            $locked = Delivery::query()->whereKey($delivery->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->delivery_status === DeliveryStatus::DELIVERED && $status !== DeliveryStatus::DELIVERED) {
                throw new DomainException('Pengantaran yang sudah berhasil tidak dapat diubah menjadi status gagal atau dijadwalkan ulang.');
            }

            $old = $locked->only(['delivery_status', 'actual_qty_delivered', 'actual_qty_returned']);

            $locked->fill([
                'delivery_status' => $status,
                'actual_qty_delivered' => $qtyDelivered,
                'actual_qty_returned' => $qtyReturned ?? 0,
                'report_received_via' => $reportVia,
                'reported_at' => now(),
                'delivered_at' => $status === DeliveryStatus::DELIVERED ? ($locked->delivered_at ?? now()) : null,
                'notes' => $notes ?? $locked->notes,
            ])->save();

            if ($status === DeliveryStatus::DELIVERED) {
                $this->recordLedger($locked, $admin);
            }

            AuditLogger::log(
                action: 'UPDATE_DELIVERY_REPORT',
                entityType: 'Delivery',
                entityId: $locked->delivery_id,
                old: $old,
                new: $locked->only(['delivery_status', 'actual_qty_delivered', 'actual_qty_returned']),
                description: 'Laporan driver untuk pengantaran #'.$locked->delivery_id.' ('.$status->label().')',
            );

            return $locked->refresh()->load('order.customer', 'route.driver', 'ledgerEntry');
        });
    }

    private function recordLedger(Delivery $delivery, Employee $admin): void
    {
        $customerId = $delivery->order?->customer_id;

        // Pelanggan walk-in (tanpa akun terdaftar) tidak memiliki saldo galon untuk dilacak.
        if ($customerId === null) {
            return;
        }

        $entry = GallonLedgerEntry::query()
            ->where('delivery_id', $delivery->delivery_id)
            ->lockForUpdate()
            ->first();

        $values = [
            'customer_id' => $customerId,
            'delivery_id' => $delivery->delivery_id,
            'order_id' => $delivery->order_id,
            'qty_delivered' => (int) $delivery->actual_qty_delivered,
            'qty_returned' => (int) ($delivery->actual_qty_returned ?? 0),
            'recorded_by_employee_id' => $admin->employee_id,
            'notes' => 'Otomatis dari laporan pengantaran #'.$delivery->delivery_id,
        ];

        if ($entry) {
            $old = $entry->only(['customer_id', 'qty_delivered', 'qty_returned']);
            $entry->fill($values);

            if ($entry->isDirty()) {
                $entry->save();
                AuditLogger::log(
                    action: 'CORRECT_DELIVERY_LEDGER',
                    entityType: 'GallonLedgerEntry',
                    entityId: $entry->ledger_id,
                    old: $old,
                    new: $entry->only(['customer_id', 'qty_delivered', 'qty_returned']),
                    description: 'Mengoreksi jumlah aktual buku besar dari pengantaran #'.$delivery->delivery_id,
                );
            }

            return;
        }

        GallonLedgerEntry::create($values + ['entry_date' => now()->toDateString()]);
    }
}
