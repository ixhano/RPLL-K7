<?php

namespace App\Support;

/** Builds a small, dependency-free PDF for the finance journal export. */
class FinancialReportPdf
{
    /**
     * @param  array{income: float, expense: float, net: float}  $summary
     * @param  array<int, array{date: string, type: string, description: string, source: string, amount: string, balance: string}>  $rows
     */
    public function build(string $from, string $to, array $summary, array $rows): string
    {
        $pageContents = [];
        $page = [];
        $y = 0;

        $startPage = function (int $pageNumber) use (&$page, &$y, $from, $to, $summary): void {
            $page = [];
            $page[] = '0.16 0.31 0.55 rg';
            $page[] = $this->text(40, 553, 'LAPORAN KEUANGAN TOKO GALON SARI ALAM', 16);
            $page[] = '0 0 0 rg';
            $page[] = $this->text(40, 532, 'Periode: '.$from.' sampai '.$to, 9);

            if ($pageNumber === 1) {
                $page[] = $this->text(40, 510, 'Pemasukan: Rp '.number_format($summary['income'], 2, ',', '.'), 9);
                $page[] = $this->text(250, 510, 'Pengeluaran: Rp '.number_format($summary['expense'], 2, ',', '.'), 9);
                $page[] = $this->text(495, 510, 'Bersih: Rp '.number_format($summary['net'], 2, ',', '.'), 9);
            }

            $page[] = '0.45 G';
            $page[] = '40 487 m 802 487 l S';
            $page[] = '0 g';
            $page[] = $this->text(40, 472, 'Tanggal', 8);
            $page[] = $this->text(110, 472, 'Tipe', 8);
            $page[] = $this->text(165, 472, 'Keterangan', 8);
            $page[] = $this->text(400, 472, 'Sumber', 8);
            $page[] = $this->text(575, 472, 'Nominal', 8);
            $page[] = $this->text(690, 472, 'Saldo periode', 8);
            $page[] = '0.75 G';
            $page[] = '40 463 m 802 463 l S';
            $page[] = '0 G';
            $y = 447;
        };

        $startPage(1);

        if ($rows === []) {
            $page[] = $this->text(40, $y, 'Tidak ada transaksi pada periode dan jenis laporan yang dipilih.', 9);
        } else {
            foreach ($rows as $row) {
                $descriptionLines = explode("\n", wordwrap($row['description'], 38, "\n", true));
                $rowHeight = max(18, count($descriptionLines) * 9);

                if ($y - $rowHeight < 45) {
                    $pageContents[] = $page;
                    $startPage(count($pageContents) + 1);
                }

                $page[] = $this->text(40, $y, $this->clip($row['date'], 16), 7);
                $page[] = $this->text(110, $y, $this->clip($row['type'], 12), 7);
                $page[] = $this->text(400, $y, $this->clip($row['source'], 31), 7);
                $page[] = $this->text(575, $y, $this->clip($row['amount'], 16), 7);
                $page[] = $this->text(690, $y, $this->clip($row['balance'], 16), 7);
                foreach ($descriptionLines as $lineIndex => $line) {
                    $page[] = $this->text(165, $y - ($lineIndex * 9), $line, 7);
                }
                $y -= $rowHeight;
            }
        }

        $pageContents[] = $page;
        $pageCount = count($pageContents);

        foreach ($pageContents as $index => &$commands) {
            $commands[] = '0.6 G';
            $commands[] = '40 35 m 802 35 l S';
            $commands[] = '0 g';
            $commands[] = $this->text(40, 22, 'Laporan operasional internal — dibuat oleh Admin', 8);
            $commands[] = $this->text(755, 22, 'Halaman '.($index + 1).' dari '.$pageCount, 8);
        }
        unset($commands);

        return $this->assemble($pageContents);
    }

    private function text(int $x, int $y, string $text, int $size): string
    {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        $encoded = $encoded === false ? '' : $encoded;
        $encoded = preg_replace('/[\x00-\x1F\x7F]/', ' ', $encoded) ?? '';
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $encoded);

        return 'BT /F1 '.$size.' Tf 1 0 0 1 '.$x.' '.$y.' Tm ('.$escaped.') Tj ET';
    }

    private function clip(string $value, int $limit): string
    {
        return function_exists('mb_substr') ? mb_substr($value, 0, $limit) : substr($value, 0, $limit);
    }

    /** @param array<int, array<int, string>> $pages */
    private function assemble(array $pages): string
    {
        $fontId = 3 + (2 * count($pages));
        $objects = [];
        $kids = [];

        foreach ($pages as $index => $commands) {
            $pageId = 3 + (2 * $index);
            $contentId = $pageId + 1;
            $kids[] = $pageId.' 0 R';
            $stream = implode("\n", $commands)."\n";

            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 '.$fontId.' 0 R >> >> /Contents '.$contentId.' 0 R >>';
            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream."endstream";
        }

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($pages).' >>';
        $objects[$fontId] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$body."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $objectCount = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 ".$objectCount."\n0000000000 65535 f \n";

        for ($id = 1; $id < $objectCount; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id] ?? 0);
        }

        $pdf .= 'trailer << /Size '.$objectCount." /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF";

        return $pdf;
    }
}
