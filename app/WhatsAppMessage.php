<?php

namespace App;

use App\Models\HarvestSale;
use App\Models\HarvestShippingLog;
use App\Models\WorkerShareSlip;

class WhatsAppMessage
{
    public static function phone(?string $phone): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone ?? '');
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return strlen($digits) >= 8 && strlen($digits) <= 15 ? $digits : null;
    }

    public static function link(?string $phone, string $message): ?string
    {
        $number = self::phone($phone);

        return $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($message) : null;
    }

    public static function slip(WorkerShareSlip $slip): string
    {
        return implode("\n", [
            'Slip Bagi Hasil '.$slip->number, 'Pekerja: '.$slip->worker_name,
            'Tanggal jual: '.$slip->sale_date->format('d/m/Y'), 'Blok: '.$slip->plot_name,
            'Penjualan: Rp'.number_format($slip->gross_amount, 0, ',', '.'),
            'Angkut: Rp'.number_format($slip->shipping_amount, 0, ',', '.'),
            'Potongan pupuk: Rp'.number_format($slip->fertilizer_deduction, 0, ',', '.'),
            'Potongan kasbon: Rp'.number_format($slip->cash_advance_deduction, 0, ',', '.'),
            'Bersih pekerja: Rp'.number_format($slip->net_payable, 0, ',', '.'),
            'Dicairkan: Rp'.number_format($slip->paidAmount(), 0, ',', '.'),
            'Sisa pencairan: Rp'.number_format($slip->balance(), 0, ',', '.'), 'Status: '.$slip->status(),
        ]);
    }

    public static function shipment(HarvestShippingLog $log): string
    {
        return 'Konfirmasi biaya angkut '.$log->sale->invoice_number."\nTanggal: ".$log->recorded_at->format('d/m/Y')
            ."\nPengangkut: ".($log->transporter_name ?? '-')."\nBerat: ".$log->quantity_kg.' kg'
            ."\nTarif: Rp".number_format($log->shipping_rate, 0, ',', '.').'/kg'
            ."\nBiaya: Rp".number_format($log->amount, 0, ',', '.')
            ."\nStatus pengiriman: ".($log->action === 'shipped' ? 'Dikirim' : 'Dibatalkan');
    }

    public static function transporter(HarvestSale $sale): string
    {
        return 'Informasi penjualan '.$sale->invoice_number."\nTanggal jual: ".$sale->sale_date->format('d/m/Y')
            ."\nPekerja: ".$sale->harvest->worker->name."\nTujuan jual: ".$sale->buyer_name
            ."\nBerat: ".$sale->quantity_kg.' kg'."\nTarif angkut: Rp".number_format($sale->shippingRate(), 0, ',', '.').'/kg'
            ."\nStatus pengiriman: ".($sale->shipped_at ? 'Sudah dikirim' : 'Belum dikirim');
    }
}
