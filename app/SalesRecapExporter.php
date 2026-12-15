<?php

namespace App;

use App\Models\HarvestSale;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesRecapExporter
{
    /** @param Collection<int, HarvestSale> $sales
     * @param  array{from: ?string, to: ?string, worker_id: ?int, search: string}  $filters
     */
    public function pdf(Collection $sales, array $filters): StreamedResponse
    {
        $html = view('admin.sales-recap-print', ['sales' => $sales, 'filters' => $filters])->render();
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
        $renderer->setPaper('A4', 'landscape');
        $renderer->render();
        $content = $renderer->output();

        return response()->streamDownload(function () use ($content): void {
            echo $content;
        }, 'rekap-semua-penjualan.pdf', ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store']);
    }

    /** @param Collection<int, HarvestSale> $sales */
    public function excel(Collection $sales): StreamedResponse
    {
        return response()->streamDownload(function () use ($sales): void {
            $workbook = new Spreadsheet;
            try {
                $sheet = $workbook->getActiveSheet();
                $sheet->setTitle('Semua Penjualan');
                $sheet->fromArray([['Waktu Input', 'Tanggal Jual', 'Pekerja', 'Tujuan Jual', 'Invoice', 'Berat (kg)', 'Harga/kg', 'Penjualan Kotor', 'Tarif Angkut/kg', 'Biaya Angkut', 'Status Pengiriman', 'Biaya Angkut Dicatat', 'Status Pembayaran Pembeli', 'Nomor Slip']]);
                $row = 2;
                foreach ($sales as $sale) {
                    $worker = $sale->harvest->worker->name;
                    $strings = [
                        1 => $sale->created_at->format('Y-m-d H:i:s'), 2 => $sale->sale_date->toDateString(), 3 => $worker,
                        4 => $sale->buyer_name, 5 => $sale->invoice_number,
                        11 => $sale->shipped_at ? 'Sudah dikirim' : 'Belum dikirim',
                        13 => $sale->paymentStatus(), 14 => $sale->activeSlip?->number ?? 'Slip individual tidak tersedia',
                    ];
                    foreach ($strings as $column => $value) {
                        $sheet->setCellValueExplicit([$column, $row], $value, DataType::TYPE_STRING);
                    }
                    $numbers = [
                        (float) $sale->quantity_kg, $sale->unit_price, $sale->total_amount, $sale->shippingRate(),
                        HarvestSale::calculateTotal((string) $sale->quantity_kg, $sale->shippingRate()), $sale->shippingExpense?->amount ?? 0,
                    ];
                    foreach ($numbers as $index => $value) {
                        $column = [6, 7, 8, 9, 10, 12][$index];
                        $sheet->setCellValue([$column, $row], $value);
                    }
                    $row++;
                }
                $sheet->setCellValue([1, $row], 'TOTAL');
                foreach ([6 => 'F', 8 => 'H', 10 => 'J'] as $column => $letter) {
                    $sheet->setCellValue([$column, $row], $row === 2 ? 0 : '=SUM('.$letter.'2:'.$letter.($row - 1).')');
                }
                foreach (range('A', 'N') as $column) {
                    $sheet->getColumnDimension($column)->setAutoSize(true);
                }
                (new Xlsx($workbook))->save('php://output');
            } finally {
                $workbook->disconnectWorksheets();
            }
        }, 'rekap-semua-penjualan.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'private, no-store']);
    }
}
