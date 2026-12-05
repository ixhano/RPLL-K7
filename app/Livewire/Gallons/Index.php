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

    public ?int $editingDefectId = null;

    public ?int $deletingDefectId = null;

    public string $reportDate = '';

    public string $defectItemName = '';

    public bool $compensationLocked = false;

    public ?int $customerId = null;

    public string $defectSource = 'INTERNAL';

    public string $defectType = '';

    public string $quantity = '1';

    public string $actionTaken = '';

    public string $customDefectType = '';

    public string $customActionTaken = '';

    public string $compensationStatus = 'NOT_APPLICABLE';

    public string $compensationAmount = '0';

    public string $description = '';

    private function nineteenLiterGallonItem(): ?SupplyItem
    {
        return SupplyItem::query()
            ->active()
            ->where('item_category', 'GALON')
            ->where(fn ($query) => $this->whereNineteenLiterName($query))
            ->orderBy('item_id')
            ->first();
    }

    private function gallonDefectsQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return DefectReport::query()->whereHas('item', function ($query) {
            $query->where('item_category', 'GALON')
                ->where(fn ($nameQuery) => $this->whereNineteenLiterName($nameQuery));
        });
    }

    private function whereNineteenLiterName($query): void
    {
        $query->whereRaw('LOWER(item_name) LIKE ?', ['%19l%'])
            ->orWhereRaw('LOWER(item_name) LIKE ?', ['%19 liter%']);
    }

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
        $item = $this->nineteenLiterGallonItem();
        $this->reset(['editingDefectId', 'customerId', 'defectType', 'actionTaken', 'customDefectType', 'customActionTaken', 'description']);
        $this->reportDate = now()->toDateString();
        $this->defectItemName = $item?->item_name ?? 'Galon kosong 19L belum terdaftar';
        $this->compensationLocked = false;
        $this->defectSource = 'INTERNAL';
        $this->quantity = '1';
        $this->compensationStatus = 'NOT_APPLICABLE';
        $this->compensationAmount = '0';
        $this->resetValidation();
        $this->showDefectModal = true;
    }

    public function editDefect(int $defectId): void
    {
        $defect = $this->gallonDefectsQuery()->with(['item', 'journal'])->findOrFail($defectId);
        $damageTypes = ['Bocor' => 'BOCOR', 'Retak' => 'RETAK', 'Pecah' => 'PECAH', 'Leher rusak' => 'LEHER_RUSAK'];
        $actions = ['Ganti rugi' => 'GANTI_RUGI', 'Afkir' => 'AFKIR', 'Perbaikan' => 'PERBAIKAN'];

        $this->editingDefectId = $defect->defect_id;
        $this->reportDate = $defect->report_date->toDateString();
        $this->defectItemName = $this->nineteenLiterGallonItem()?->item_name ?? 'Galon kosong 19L belum terdaftar';
        $this->customerId = $defect->customer_id;
        $this->defectSource = $defect->defect_source->value;
        $this->defectType = $damageTypes[$defect->defect_type] ?? 'OTHER';
        $this->customDefectType = $this->defectType === 'OTHER' ? $defect->defect_type : '';
        $this->quantity = (string) $defect->quantity;
        $this->actionTaken = $actions[$defect->action_taken] ?? 'OTHER';
        $this->customActionTaken = $this->actionTaken === 'OTHER' ? $defect->action_taken : '';
        $this->compensationStatus = $defect->compensation_status->value;
        $this->compensationAmount = (string) $defect->compensation_amount;
        $this->compensationLocked = $defect->compensation_status === CompensationStatus::PAID || $defect->journal !== null;
        $this->description = $defect->description ?? '';

        $this->resetValidation();
        $this->showDefectModal = true;
    }

    public function saveDefect(): void
    {
        $existing = $this->editingDefectId
            ? $this->gallonDefectsQuery()->with('journal')->findOrFail($this->editingDefectId)
            : null;
        $compensationLocked = $existing && ($existing->compensation_status === CompensationStatus::PAID || $existing->journal !== null);
        $rules = [
            'reportDate' => ['required', 'date'],
            'customerId' => ['nullable', 'integer', 'exists:customers,customer_id'],
            'defectSource' => ['required', 'in:INTERNAL,CUSTOMER_REPORT,RETURN_FINDING'],
            'defectType' => ['required', 'in:BOCOR,RETAK,PECAH,LEHER_RUSAK,OTHER'],
            'customDefectType' => ['required_if:defectType,OTHER', 'nullable', 'string', 'max:60'],
            'quantity' => ['required', 'integer', 'min:1'],
            'actionTaken' => ['required', 'in:GANTI_RUGI,AFKIR,PERBAIKAN,OTHER'],
            'customActionTaken' => ['required_if:actionTaken,OTHER', 'nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];

        if (! $compensationLocked) {
            $rules['compensationStatus'] = ['required', 'in:NOT_APPLICABLE,PENDING,PAID'];
            $rules['compensationAmount'] = ['nullable', 'numeric', 'min:0'];
        }

        $this->validate($rules);

        $item = $this->nineteenLiterGallonItem();

        if (! $item) {
            $this->addError('defectItemName', 'Tambahkan galon kosong 19L yang aktif pada Master Data terlebih dahulu.');

            return;
        }

        // Kerusakan internal tidak dibebankan kepada pelanggan.
        $customerId = $this->defectSource === 'INTERNAL' ? null : $this->customerId;
        $amount = $compensationLocked
            ? (float) $existing->compensation_amount
            : (float) ($this->compensationAmount !== '' ? $this->compensationAmount : 0);
        $status = $compensationLocked
            ? $existing->compensation_status
            : CompensationStatus::from($this->compensationStatus);

        if ($status === CompensationStatus::PAID && $amount <= 0) {
            $this->addError('compensationAmount', 'Nominal kompensasi harus lebih dari nol bila statusnya dibayar.');

            return;
        }
        $defectType = $this->defectType === 'OTHER' ? $this->customDefectType : [
            'BOCOR' => 'Bocor', 'RETAK' => 'Retak', 'PECAH' => 'Pecah', 'LEHER_RUSAK' => 'Leher rusak',
        ][$this->defectType];
        $actionTaken = $this->actionTaken === 'OTHER' ? $this->customActionTaken : [
            'GANTI_RUGI' => 'Ganti rugi', 'AFKIR' => 'Afkir', 'PERBAIKAN' => 'Perbaikan',
        ][$this->actionTaken];

        DB::transaction(function () use ($existing, $item, $customerId, $amount, $status, $defectType, $actionTaken) {
            if ($existing) {
                $old = $existing->getAttributes();
                $existing->fill([
                    'item_id' => $item->item_id,
                    'customer_id' => $customerId,
                    'report_date' => $this->reportDate,
                    'defect_source' => $this->defectSource,
                    'defect_type' => $defectType,
                    'quantity' => (int) $this->quantity,
                    'action_taken' => $actionTaken,
                    'compensation_status' => $status,
                    'compensation_amount' => $amount,
                    'compensation_paid_at' => $status === CompensationStatus::PAID
                        ? ($existing->compensation_paid_at ?? now())
                        : null,
                    'description' => $this->description ?: null,
                ])->save();
                $defect = $existing;
                AuditLogger::log('UPDATE', 'DefectReport', $defect->defect_id, $old, $defect->getAttributes(), 'Mengubah laporan kerusakan');
            } else {
                $defect = DefectReport::create([
                    'item_id' => $item->item_id,
                    'customer_id' => $customerId,
                    'recorded_by_employee_id' => auth()->user()->employee_id,
                    'report_date' => $this->reportDate,
                    'defect_source' => $this->defectSource,
                    'defect_type' => $defectType,
                    'quantity' => (int) $this->quantity,
                    'action_taken' => $actionTaken,
                    'compensation_status' => $status,
                    'compensation_amount' => $amount,
                    'compensation_paid_at' => $status === CompensationStatus::PAID ? now() : null,
                    'description' => $this->description ?: null,
                ]);
                AuditLogger::logModel('CREATE', $defect, null, 'Mencatat laporan kerusakan');
            }

            if ($status === CompensationStatus::PAID && $amount > 0 && ! $defect->journal()->exists()) {
                app(PostJournal::class)->handle(
                    type: JournalType::INCOME,
                    amount: $amount,
                    description: 'Kompensasi kerusakan #'.$defect->defect_id,
                    defectReport: $defect,
                );
            }

            return $defect;
        });

        $this->showDefectModal = false;
        $this->compensationLocked = false;
        session()->flash('status', $this->editingDefectId ? 'Perubahan laporan kerusakan tersimpan.' : 'Laporan kerusakan tersimpan.');
        $this->resetPage('defectsPage');
        $this->editingDefectId = null;
    }

    public function deleteDefect(int $defectId): void
    {
        $defect = $this->gallonDefectsQuery()->with('journal')->findOrFail($defectId);

        if ($defect->compensation_status === CompensationStatus::PAID || $defect->journal !== null) {
            session()->flash('status', 'Laporan tidak dapat dihapus karena sudah tercatat pada jurnal keuangan.');

            return;
        }

        $deleted = DB::transaction(function () use ($defectId) {
            $defect = $this->gallonDefectsQuery()->whereKey($defectId)->lockForUpdate()->firstOrFail();
            if ($defect->compensation_status === CompensationStatus::PAID || $defect->journal()->exists()) {
                return false;
            }

            AuditLogger::log('DELETE', 'DefectReport', $defect->defect_id, $defect->getAttributes(), null, 'Menghapus laporan kerusakan');
            $defect->delete();

            return true;
        });

        session()->flash('status', $deleted
            ? 'Laporan kerusakan dihapus.'
            : 'Laporan tidak dapat dihapus karena sudah tercatat pada jurnal keuangan.');
        if ($deleted) {
            $this->resetPage('defectsPage');
        }
    }

    public function markCompensationPaid(int $defectId, PostJournal $postJournal): void
    {
        $defect = $this->gallonDefectsQuery()->findOrFail($defectId);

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
            'defects' => $this->gallonDefectsQuery()
                ->with(['item', 'customer', 'journal'])
                ->orderByDesc('defect_id')
                ->paginate(10, ['*'], 'defectsPage'),
            'defectQuantity' => (int) $this->gallonDefectsQuery()->sum('quantity'),
            'pendingCompensation' => $this->gallonDefectsQuery()->awaitingCompensation()->count(),
            'customers' => Customer::query()->active()->orderBy('customer_name')->get(),
            'gallon19LiterItem' => $this->nineteenLiterGallonItem(),
        ]);
    }
}
