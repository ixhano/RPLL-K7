<?php

namespace App\Livewire\Gallons;

use App\Domain\Finance\PostJournal;
use App\Domain\Support\AuditLogger;
use App\Enums\CompensationStatus;
use App\Enums\JournalType;
use App\Models\Customer;
use App\Models\DefectReport;
use App\Models\GallonLedgerEntry;
use App\Models\SupplyItem;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Buku Besar Galon')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $filter = 'all';

    // Defect form
    public bool $showDefectModal = false;

    public ?int $itemId = null;

    public ?int $customerId = null;

    public string $defectSource = 'INTERNAL';

    public string $defectType = '';

    public string $quantity = '1';

    public string $actionTaken = '';

    public string $compensationStatus = 'NOT_APPLICABLE';

    public string $compensationAmount = '0';

    public string $description = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilter(): void
    {
        $this->resetPage();
    }

    public function openDefect(): void
    {
        $this->reset(['itemId', 'customerId', 'defectType', 'actionTaken', 'description']);
        $this->defectSource = 'INTERNAL';
        $this->quantity = '1';
        $this->compensationStatus = 'NOT_APPLICABLE';
        $this->compensationAmount = '0';
        $this->resetValidation();
        $this->showDefectModal = true;
    }

    public function saveDefect(): void
    {
        $this->validate([
            'itemId' => ['required', 'integer', 'exists:supply_items,item_id'],
            'customerId' => ['nullable', 'integer', 'exists:customers,customer_id'],
            'defectSource' => ['required', 'in:INTERNAL,CUSTOMER_REPORT,RETURN_FINDING'],
            'defectType' => ['required', 'string', 'max:60'],
            'quantity' => ['required', 'integer', 'min:1'],
            'actionTaken' => ['nullable', 'string', 'max:120'],
            'compensationStatus' => ['required', 'in:NOT_APPLICABLE,PENDING,PAID'],
            'compensationAmount' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        // Kerusakan internal tidak dibebankan kepada pelanggan.
        $customerId = $this->defectSource === 'INTERNAL' ? null : $this->customerId;
        $amount = (float) ($this->compensationAmount !== '' ? $this->compensationAmount : 0);
        $status = CompensationStatus::from($this->compensationStatus);

        $defect = DB::transaction(function () use ($customerId, $amount, $status) {
            $defect = DefectReport::create([
                'item_id' => $this->itemId,
                'customer_id' => $customerId,
                'recorded_by_employee_id' => auth()->user()->employee_id,
                'report_date' => now()->toDateString(),
                'defect_source' => $this->defectSource,
                'defect_type' => $this->defectType,
                'quantity' => (int) $this->quantity,
                'action_taken' => $this->actionTaken ?: null,
                'compensation_status' => $status,
                'compensation_amount' => $amount,
                'compensation_paid_at' => $status === CompensationStatus::PAID ? now() : null,
                'description' => $this->description ?: null,
            ]);

            AuditLogger::logModel('CREATE', $defect, null, 'Mencatat laporan kerusakan');

            return $defect;
        });

        // Jurnal pemasukan kompensasi hanya bila benar-benar sudah dibayar.
        if ($status === CompensationStatus::PAID && $amount > 0) {
            app(PostJournal::class)->handle(
                type: JournalType::INCOME,
                amount: $amount,
                description: 'Kompensasi kerusakan #'.$defect->defect_id,
                defectReport: $defect,
            );
        }

        $this->showDefectModal = false;
        session()->flash('status', 'Laporan kerusakan tersimpan.');
    }

    public function markCompensationPaid(int $defectId, PostJournal $postJournal): void
    {
        $defect = DefectReport::query()->findOrFail($defectId);

        if ($defect->compensation_status === CompensationStatus::PAID) {
            return;
        }

        if ((float) $defect->compensation_amount <= 0) {
            $this->addError('compensation', 'Nominal kompensasi masih nol. Perbarui laporan terlebih dahulu.');

            return;
        }

        DB::transaction(function () use ($defect, $postJournal) {
            $defect->fill([
                'compensation_status' => CompensationStatus::PAID,
                'compensation_paid_at' => now(),
            ])->save();

            $postJournal->handle(
                type: JournalType::INCOME,
                amount: (float) $defect->compensation_amount,
                description: 'Kompensasi kerusakan #'.$defect->defect_id,
                defectReport: $defect,
            );

            AuditLogger::logModel('COMPENSATION_PAID', $defect, null, 'Kompensasi kerusakan dibayar');
        });

        session()->flash('status', 'Kompensasi ditandai sudah dibayar dan jurnal pemasukan dibuat.');
    }

    public function render()
    {
        $entries = GallonLedgerEntry::query()
            ->with(['customer', 'delivery', 'order'])
            ->when($this->search !== '', function ($q) {
                $q->whereHas('customer', fn ($c) => $c->where('customer_name', 'like', '%'.$this->search.'%'))
                    ->orWhereHas('order', fn ($o) => $o->where('invoice_no', 'like', '%'.$this->search.'%'));
            })
            ->when($this->filter === 'outstanding', fn ($q) => $q->whereRaw('qty_delivered > qty_returned'))
            ->orderByDesc('ledger_id')
            ->paginate(10);

        $customersWithDebt = Customer::query()
            ->withSum('ledgerEntries as total_delivered', 'qty_delivered')
            ->withSum('ledgerEntries as total_returned', 'qty_returned')
            ->get()
            ->filter(fn ($c) => ((int) $c->total_delivered - (int) $c->total_returned) > 0);

        return view('livewire.gallons.index', [
            'entries' => $entries,
            'totalDelivered' => (int) GallonLedgerEntry::query()->sum('qty_delivered'),
            'totalReturned' => (int) GallonLedgerEntry::query()->sum('qty_returned'),
            'outstandingCustomers' => $customersWithDebt->count(),
            'defects' => DefectReport::query()
                ->with(['item', 'customer', 'journal'])
                ->orderByDesc('defect_id')
                ->limit(10)
                ->get(),
            'defectQuantity' => (int) DefectReport::query()->sum('quantity'),
            'pendingCompensation' => DefectReport::query()->awaitingCompensation()->count(),
            'customers' => Customer::query()->active()->orderBy('customer_name')->get(),
            'items' => SupplyItem::query()->active()->orderBy('item_name')->get(),
        ]);
    }
}
