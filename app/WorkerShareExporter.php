<?php

namespace App;

use App\Models\WorkerShareSlip;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkerShareExporter
{
    public function slipPdf(WorkerShareSlip $slip): StreamedResponse
    {
        return $this->pdf(view('admin.worker-share-print', ['slip' => $slip, 'pdf' => true])->render(), $slip->number.'.pdf');
    }

    /** @param Collection<int, WorkerShareSlip> $slips
     * @param  array<string, mixed>  $filters
     */
    public function reportPdf(Collection $slips, array $filters): StreamedResponse
    {
        return $this->pdf(view('admin.worker-share-report-print', ['slips' => $slips, 'filters' => $filters])->render(), 'laporan-bagi-hasil.pdf', 'landscape');
    }

    /** @param Collection<int, WorkerShareSlip> $slips */
    public function excel(Collection $slips): StreamedResponse
    {
        return response()->streamDownload(function () use ($slips): void {
            $workbook = new Spreadsheet;
            try {
                $sheet = $workbook->getActiveSheet();
                $sheet->setTitle('Bagi Hasil');
                $sheet->fromArray([['Tanggal Jual', 'Nomor Slip', 'Pekerja', 'Blok', 'Pembeli', 'Status', 'Berat (kg)', 'Harga per kg', 'Penjualan', 'Biaya Angkut', 'Hak Pekerja 50%', 'Bagian Pemilik sebelum Pupuk', 'Cicilan Pupuk', 'Kasbon', 'Bersih Pekerja', 'Dicairkan', 'Sisa Pencairan']]);
                $row = 2;
                foreach ($slips as $slip) {
                    $strings = [$slip->sale_date->toDateString(), $slip->number, $slip->worker_name, $slip->plot_name, $slip->buyer_name, $slip->status()];
                    foreach ($strings as $index => $value) {
                        $sheet->setCellValueExplicit([$index + 1, $row], $value, DataType::TYPE_STRING);
                    }
                    $numbers = [(float) $slip->quantity_kg, $slip->unit_price, $slip->gross_amount, $slip->shipping_amount, $slip->worker_share, $slip->owner_share, $slip->fertilizer_deduction, $slip->cash_advance_deduction, $slip->net_payable, $slip->paidAmount(), $slip->balance()];
                    foreach ($numbers as $index => $value) {
                        $sheet->setCellValueExplicit([$index + 7, $row], $value, DataType::TYPE_NUMERIC);
                    }
                    $row++;
                }
                $active = $slips->whereNull('cancelled_at');
                $sheet->setCellValueExplicit('A'.$row, 'TOTAL AKTIF', DataType::TYPE_STRING);
                $totals = [$active->sum(fn ($slip) => (float) $slip->quantity_kg), null, $active->sum('gross_amount'), $active->sum('shipping_amount'), $active->sum('worker_share'), $active->sum('owner_share'), $active->sum('fertilizer_deduction'), $active->sum('cash_advance_deduction'), $active->sum('net_payable'), $active->sum(fn ($slip) => $slip->paidAmount()), $active->sum(fn ($slip) => $slip->balance())];
                foreach ($totals as $index => $value) {
                    if ($value !== null) {
                        $sheet->setCellValueExplicit([$index + 7, $row], $value, DataType::TYPE_NUMERIC);
                    }
                }
                $sheet->getStyle('A1:Q1')->getFont()->setBold(true);
                $sheet->getStyle('G2:G'.$row)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle('H2:Q'.$row)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->freezePane('A2');
                $sheet->setAutoFilter('A1:Q'.max(1, $row - 1));
                foreach (range('A', 'Q') as $column) {
                    $sheet->getColumnDimension($column)->setAutoSize(true);
                }
                (new Xlsx($workbook))->save('php://output');
            } finally {
                $workbook->disconnectWorksheets();
            }
        }, 'laporan-bagi-hasil.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'private, no-store']);
    }

    private function pdf(string $html, string $filename, string $orientation = 'portrait'): StreamedResponse
    {
        $directory = storage_path('app/pdf-cache');
        File::ensureDirectoryExists($directory);
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('tempDir', $directory);
        $options->set('fontCache', $directory);
        $renderer = new Dompdf($options);
        $renderer->loadHtml($html, 'UTF-8');
        $renderer->setPaper('A4', $orientation);
        $renderer->render();
        $content = $renderer->output();

        return response()->streamDownload(function () use ($content): void {
            echo $content;
        }, $filename, ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store']);
    }
}
