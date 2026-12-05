<?php

namespace App\Livewire\Finance;

use App\Models\FinancialJournal;
use App\Support\FinancialReportPdf;
use App\Support\XlsxWriter;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.app')]
#[Title('Laporan Keuangan')]
class Index extends Component
{
    use WithPagination;

    public string $from = '';

    public string $to = '';

    public string $type = 'ALL';

    public function mount(): void
    {
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->toDateString();
    }

    public function updatedFrom(): void
    {
        $this->resetPage();
    }

    public function updatedTo(): void
    {
        $this->resetPage();
    }

    public function updatedType(): void
    {
        $this->resetPage();
    }

    public function resetPeriod(): void
    {
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->toDateString();
        $this->type = 'ALL';
        $this->resetPage();
    }

    /**
     * @return Builder<FinancialJournal>
     */
    private function query()
    {
        return FinancialJournal::query()
            ->with([
                'salesOrder.lines.product',
                'purchaseOrder.lines.item',
                'defectReport.item',
                'defectReport.customer',
            ])
            ->between($this->from, $this->to)
            ->when($this->type !== 'ALL', fn ($q) => $q->where('journal_type', $this->type));
    }

    public function exportCsv(): StreamedResponse
    {
        $rows = $this->query()->orderBy('journal_date')->get();
        $filename = 'jurnal-'.$this->from.'-'.$this->to.'.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8 dengan benar.
            fputcsv($handle, ['Tanggal', 'Tipe', 'Deskripsi', 'Sumber', 'Nominal', 'Saldo Berjalan']);

            $balance = 0.0;

            foreach ($rows as $row) {
                $balance += $row->journal_type->sign() * (float) $row->amount;
                fputcsv($handle, [
                    $row->journal_date?->format('Y-m-d H:i'),
                    $row->journal_type->label(),
                    $this->journalDescription($row),
                    $this->sourceLabel($row),
                    number_format((float) $row->amount, 2, ',', '.'),
                    number_format($balance, 2, ',', '.'),
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportXlsx()
    {
        $rows = $this->query()->orderBy('journal_date')->get();
        $balance = 0.0;
        $data = [];

        foreach ($rows as $row) {
            $balance += $row->journal_type->sign() * (float) $row->amount;
            $data[] = [
                $row->journal_date?->format('Y-m-d H:i'),
                $row->journal_type->label(),
                $this->journalDescription($row),
                $this->sourceLabel($row),
                (float) $row->amount,
                $balance,
            ];
        }

        $content = app(XlsxWriter::class)->build(
            ['Tanggal', 'Tipe', 'Deskripsi', 'Sumber', 'Nominal', 'Saldo Berjalan'],
            $data,
            'Jurnal',
        );

        $filename = 'jurnal-'.$this->from.'-'.$this->to.'.xlsx';

        return response()->streamDownload(
            fn () => print $content,
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function exportPdf(): StreamedResponse
    {
        $rows = $this->query()->orderBy('journal_date')->orderBy('journal_id')->get();
        $balance = 0.0;
        $data = [];

        foreach ($rows as $row) {
            $balance += $row->journal_type->sign() * (float) $row->amount;
            $data[] = [
                'date' => $row->journal_date?->format('Y-m-d H:i') ?? '-',
                'type' => $row->journal_type->label(),
                'description' => $this->journalDescription($row),
                'source' => $this->sourceLabel($row),
                'amount' => number_format((float) $row->amount, 2, ',', '.'),
                'balance' => number_format($balance, 2, ',', '.'),
            ];
        }

        $income = (float) $this->query()->income()->sum('amount');
        $expense = (float) $this->query()->expense()->sum('amount');
        $content = app(FinancialReportPdf::class)->build($this->from, $this->to, [
            'income' => $income,
            'expense' => $expense,
            'net' => $income - $expense,
        ], $data);

        return response()->streamDownload(
            fn () => print $content,
            'jurnal-'.$this->from.'-'.$this->to.'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    private function sourceLabel(FinancialJournal $journal): string
    {
        return match (true) {
            $journal->sales_order_id !== null => 'Penjualan '.($journal->salesOrder?->invoice_no ?? '#'.$journal->sales_order_id),
            $journal->purchase_order_id !== null => 'PO '.($journal->purchaseOrder?->po_no ?? '#'.$journal->purchase_order_id),
            $journal->defect_report_id !== null => 'Kompensasi #'.$journal->defect_report_id,
            default => '-',
        };
    }

    private function journalDescription(FinancialJournal $journal): string
    {
        if ($journal->salesOrder) {
            $items = $journal->salesOrder->lines
                ->map(fn ($line) => ($line->product?->product_name ?? 'Produk').' × '.$line->quantity)
                ->implode(', ');

            if ($items !== '') {
                return 'Penjualan: '.$items;
            }
        }

        if ($journal->purchaseOrder) {
            $items = $journal->purchaseOrder->lines
                ->filter(fn ($line) => $line->qty_received > 0)
                ->map(fn ($line) => ($line->item?->item_name ?? 'Barang').' × '.$line->qty_received.' kemasan')
                ->implode(', ');

            if ($items !== '') {
                return 'Pembelian diterima: '.$items;
            }
        }

        if ($journal->defectReport) {
            $defect = $journal->defectReport;
            $customer = $defect->customer?->customer_name;
            $description = 'Kompensasi kerusakan: '.$defect->defect_type.' '.($defect->item?->item_name ?? 'galon 19L');

            return $customer ? $description.' — '.$customer : $description;
        }

        return $journal->description;
    }

    public function render()
    {
        $journals = $this->query()->orderByDesc('journal_date')->orderByDesc('journal_id')->paginate(15);

        $income = (float) $this->query()->income()->sum('amount');
        $expense = (float) $this->query()->expense()->sum('amount');

        // Saldo berjalan dihitung dari seluruh jurnal sampai akhir periode.
        $runningBalance = (float) FinancialJournal::query()
            ->where('journal_date', '<=', $this->to.' 23:59:59')
            ->get()
            ->sum(fn (FinancialJournal $j) => $j->journal_type->sign() * (float) $j->amount);

        return view('livewire.finance.index', [
            'journals' => $journals,
            'income' => $income,
            'expense' => $expense,
            'net' => $income - $expense,
            'runningBalance' => $runningBalance,
            'sourceLabel' => fn (FinancialJournal $j) => $this->sourceLabel($j),
            'journalDescription' => fn (FinancialJournal $j) => $this->journalDescription($j),
        ]);
    }
}
