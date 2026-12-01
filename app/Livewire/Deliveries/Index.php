<?php

namespace App\Livewire\Deliveries;

use App\Domain\Delivery\ConfirmDeliveryReport;
use App\Domain\Support\AuditLogger;
use App\Domain\Support\DomainException;
use App\Enums\DeliveryStatus;
use App\Enums\OrderType;
use App\Enums\UploadStatus;
use App\Enums\ValidationStatus;
use App\Models\Delivery;
use App\Models\DeliveryReceipt;
use App\Models\DeliveryRoute;
use App\Models\Employee;
use App\Models\SalesOrder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Pengiriman & Validasi Struk')]
class Index extends Component
{
    use WithFileUploads;

    public string $tab = 'all';

    // Schedule form
    public bool $showScheduleModal = false;

    public ?int $scheduleOrderId = null;

    public ?int $scheduleDriverId = null;

    public string $scheduleDate = '';

    public string $scheduleName = '';

    // Report form
    public ?int $selectedDeliveryId = null;

    public string $reportStatus = 'DELIVERED';

    public string $qtyDelivered = '';

    public string $qtyReturned = '';

    public string $reportVia = 'WHATSAPP';

    public string $reportNotes = '';

    // Receipt upload
    public $photo = null;

    public string $ocrTotal = '';

    public string $validationNote = '';

    public function mount(): void
    {
        $this->scheduleDate = now()->toDateString();
        $this->scheduleName = 'Rute '.now()->format('d/m');
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
    }

    public function openSchedule(): void
    {
        $this->reset(['scheduleOrderId', 'scheduleDriverId']);
        $this->scheduleDate = now()->toDateString();
        $this->scheduleName = 'Rute '.now()->format('d/m');
        $this->resetValidation();
        $this->showScheduleModal = true;
    }

    public function schedule(): void
    {
        $this->validate([
            'scheduleOrderId' => ['required', 'integer', 'exists:sales_orders,order_id'],
            'scheduleDriverId' => ['required', 'integer', 'exists:employees,employee_id'],
            'scheduleDate' => ['required', 'date'],
            'scheduleName' => ['required', 'string', 'max:120'],
        ]);

        $order = SalesOrder::query()->findOrFail($this->scheduleOrderId);

        if ($order->order_type !== OrderType::DELIVERY) {
            $this->addError('scheduleOrderId', 'Hanya nota bertipe delivery yang dapat dijadwalkan pengiriman.');

            return;
        }

        if ($order->deliveries()->where('delivery_status', DeliveryStatus::DELIVERED)->exists()) {
            $this->addError('scheduleOrderId', 'Nota ini sudah pernah berhasil dikirim.');

            return;
        }

        $route = DeliveryRoute::query()->firstOrCreate(
            [
                'driver_employee_id' => $this->scheduleDriverId,
                'route_date' => $this->scheduleDate,
                'route_name' => $this->scheduleName,
            ],
            ['route_status' => 'PLANNED'],
        );

        $sequence = (int) $route->deliveries()->max('sequence_no') + 1;

        $delivery = Delivery::create([
            'route_id' => $route->route_id,
            'order_id' => $order->order_id,
            'sequence_no' => $sequence,
            'delivery_status' => DeliveryStatus::ASSIGNED,
            'assigned_at' => now(),
        ]);

        AuditLogger::log(
            action: 'CREATE_DELIVERY',
            entityType: 'Delivery',
            entityId: $delivery->delivery_id,
            new: ['order_id' => $order->order_id, 'route_id' => $route->route_id],
            description: 'Menjadwalkan pengantaran untuk '.$order->invoice_no,
        );

        $this->showScheduleModal = false;
        $this->selectedDeliveryId = $delivery->delivery_id;
        $this->fillReportForm($delivery);
        session()->flash('status', 'Pengantaran untuk '.$order->invoice_no.' berhasil dijadwalkan.');
    }

    public function selectDelivery(int $deliveryId): void
    {
        $delivery = Delivery::query()->with('order')->findOrFail($deliveryId);
        $this->selectedDeliveryId = $delivery->delivery_id;
        $this->fillReportForm($delivery);
        $this->reset(['photo', 'ocrTotal', 'validationNote']);
        $this->resetValidation();
    }

    private function fillReportForm(Delivery $delivery): void
    {
        $this->reportStatus = $delivery->delivery_status->value;
        $this->qtyDelivered = (string) ($delivery->actual_qty_delivered ?? '');
        $this->qtyReturned = (string) ($delivery->actual_qty_returned ?? '');
        $this->reportVia = $delivery->report_received_via ?? 'WHATSAPP';
        $this->reportNotes = $delivery->notes ?? '';
    }

    public function saveReport(ConfirmDeliveryReport $confirm): void
    {
        $this->validate([
            'selectedDeliveryId' => ['required', 'integer', 'exists:deliveries,delivery_id'],
            'reportStatus' => ['required', 'in:ASSIGNED,DELIVERED,FAILED,RESCHEDULED'],
            'qtyDelivered' => ['nullable', 'integer', 'min:0'],
            'qtyReturned' => ['nullable', 'integer', 'min:0'],
            'reportNotes' => ['nullable', 'string', 'max:1000'],
        ]);

        $delivery = Delivery::query()->findOrFail($this->selectedDeliveryId);

        try {
            $confirm->handle(
                delivery: $delivery,
                status: DeliveryStatus::from($this->reportStatus),
                admin: auth()->user()->employee,
                qtyDelivered: $this->qtyDelivered !== '' ? (int) $this->qtyDelivered : null,
                qtyReturned: $this->qtyReturned !== '' ? (int) $this->qtyReturned : 0,
                reportVia: $this->reportVia,
                notes: $this->reportNotes !== '' ? $this->reportNotes : null,
            );
        } catch (DomainException $e) {
            $this->addError('reportStatus', $e->getMessage());

            return;
        }

        $this->fillReportForm($delivery->refresh());
        session()->flash('status', 'Laporan pengantaran #'.$delivery->delivery_id.' tersimpan.');
    }

    public function uploadReceipt(): void
    {
        $this->validate([
            'selectedDeliveryId' => ['required', 'integer', 'exists:deliveries,delivery_id'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $path = $this->photo->store('receipts', 'local');

        DeliveryReceipt::create([
            'delivery_id' => $this->selectedDeliveryId,
            'photo_path' => $path,
            'captured_at' => now(),
            'upload_status' => UploadStatus::UPLOADED,
            'uploaded_at' => now(),
            'uploaded_by_employee_id' => auth()->user()->employee_id,
            'validation_status' => ValidationStatus::PENDING,
        ]);

        $this->reset('photo');
        session()->flash('status', 'Foto struk tersimpan pada penyimpanan privat dan menunggu pemeriksaan.');
    }

    public function runBaselineCheck(int $receiptId): void
    {
        $receipt = DeliveryReceipt::query()->with('delivery.order')->findOrFail($receiptId);

        $this->validate([
            'ocrTotal' => ['required', 'numeric', 'min:0'],
        ], [], ['ocrTotal' => 'total hasil pembacaan']);

        $orderTotal = (float) $receipt->delivery->order->total_amount;
        $extracted = (float) $this->ocrTotal;

        $receipt->fill([
            'extracted_total' => $extracted,
            'extracted_text' => 'Baseline pemeriksaan manual — EasyOCR belum terpasang.',
            'ocr_confidence' => null,
            'validation_status' => abs($extracted - $orderTotal) < 0.01
                ? ValidationStatus::MATCHED
                : ValidationStatus::NEEDS_REVIEW,
        ])->save();

        AuditLogger::log(
            action: 'OCR_BASELINE_CHECK',
            entityType: 'DeliveryReceipt',
            entityId: $receipt->receipt_id,
            new: ['extracted_total' => $extracted, 'status' => $receipt->validation_status->value],
            description: 'Pemeriksaan baseline struk #'.$receipt->receipt_id,
        );

        $this->reset('ocrTotal');
        session()->flash('status', 'Pemeriksaan baseline selesai: '.$receipt->validation_status->label().'.');
    }

    public function approveReceipt(int $receiptId): void
    {
        $receipt = DeliveryReceipt::query()->findOrFail($receiptId);

        $receipt->fill([
            'validation_status' => ValidationStatus::APPROVED,
            'validated_at' => now(),
            'validated_by_employee_id' => auth()->user()->employee_id,
            'validation_note' => $this->validationNote !== '' ? $this->validationNote : 'Disetujui Admin.',
        ])->save();

        AuditLogger::log(
            action: 'APPROVE_RECEIPT',
            entityType: 'DeliveryReceipt',
            entityId: $receipt->receipt_id,
            new: ['status' => 'APPROVED'],
            description: 'Menyetujui struk #'.$receipt->receipt_id,
        );

        $this->reset('validationNote');
        session()->flash('status', 'Struk disetujui.');
    }

    public function rejectReceipt(int $receiptId): void
    {
        $receipt = DeliveryReceipt::query()->findOrFail($receiptId);

        $receipt->fill([
            'validation_status' => ValidationStatus::REJECTED,
            'validated_at' => now(),
            'validated_by_employee_id' => auth()->user()->employee_id,
            'validation_note' => $this->validationNote !== '' ? $this->validationNote : 'Ditolak Admin.',
        ])->save();

        AuditLogger::log(
            action: 'REJECT_RECEIPT',
            entityType: 'DeliveryReceipt',
            entityId: $receipt->receipt_id,
            new: ['status' => 'REJECTED'],
            description: 'Menolak struk #'.$receipt->receipt_id,
        );

        $this->reset('validationNote');
        session()->flash('status', 'Struk ditolak.');
    }

    public function render()
    {
        $base = Delivery::query()->with(['order.customer', 'route.driver', 'receipts', 'ledgerEntry']);

        $deliveries = match ($this->tab) {
            'pending' => (clone $base)->where('delivery_status', DeliveryStatus::ASSIGNED),
            'review' => (clone $base)->whereHas('receipts', fn ($q) => $q->where('validation_status', ValidationStatus::NEEDS_REVIEW)),
            default => $base,
        };

        $deliveries = $deliveries->orderByDesc('delivery_id')->limit(30)->get();

        $selected = $this->selectedDeliveryId
            ? Delivery::query()->with(['order.customer', 'order.lines', 'route.driver', 'receipts', 'ledgerEntry'])
                ->find($this->selectedDeliveryId)
            : null;

        return view('livewire.deliveries.index', [
            'deliveries' => $deliveries,
            'selected' => $selected,
            'counts' => [
                'all' => Delivery::query()->count(),
                'pending' => Delivery::query()->where('delivery_status', DeliveryStatus::ASSIGNED)->count(),
                'review' => DeliveryReceipt::query()->where('validation_status', ValidationStatus::NEEDS_REVIEW)->count(),
            ],
            'drivers' => Employee::query()->drivers()->orderBy('employee_name')->get(),
            'deliveryOrders' => SalesOrder::query()
                ->where('order_type', OrderType::DELIVERY)
                ->paid()
                ->whereDoesntHave('deliveries', fn ($q) => $q->whereIn('delivery_status', [
                    DeliveryStatus::ASSIGNED,
                    DeliveryStatus::DELIVERED,
                ]))
                ->with('customer')
                ->orderByDesc('order_id')
                ->get(),
        ]);
    }
}
