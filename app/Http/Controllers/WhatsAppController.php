<?php

namespace App\Http\Controllers;

use App\Models\HarvestSale;
use App\Models\HarvestShippingLog;
use App\Models\Worker;
use App\Models\WorkerShareSlip;
use App\WhatsAppMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WhatsAppController extends Controller
{
    public function slip(Request $request, int $slip): View
    {
        Gate::authorize('menu-access', ['whatsapp_sharing', 'read']);
        Gate::authorize('menu-access', ['worker_shares', 'read']);
        $item = WorkerShareSlip::visibleTo($request->user())->with('payments')->findOrFail($slip);
        $phone = Worker::findOrFail($item->worker_id)->phone;
        $message = WhatsAppMessage::slip($item);

        return view('admin.whatsapp-share', ['title' => 'Bagikan '.$item->number, 'recipient' => $item->worker_name, 'phone' => $phone,
            'message' => $message, 'waUrl' => WhatsAppMessage::link($phone, $message), 'pdfUrl' => route('worker-shares.pdf', $item->id),
            'backUrl' => route('worker-shares.show', $item->id), 'filename' => $item->number.'.pdf']);
    }

    public function shipment(Request $request, int $log): View
    {
        Gate::authorize('menu-access', ['whatsapp_sharing', 'read']);
        Gate::authorize('menu-access', ['harvest_sales', 'read']);
        $item = HarvestShippingLog::with('sale')->whereHas('sale', fn ($query) => $query->visibleTo($request->user()))->findOrFail($log);
        $message = WhatsAppMessage::shipment($item);

        return view('admin.whatsapp-share', ['title' => 'Kontak Pengangkut', 'recipient' => $item->transporter_name ?? 'Pengangkut', 'phone' => $item->transporter_phone,
            'message' => $message, 'waUrl' => WhatsAppMessage::link($item->transporter_phone, $message), 'pdfUrl' => null,
            'backUrl' => route('harvest-sales.shipping-log'), 'filename' => null]);
    }

    public function transporter(Request $request, int $sale): View
    {
        Gate::authorize('menu-access', ['whatsapp_sharing', 'read']);
        Gate::authorize('menu-access', ['harvest_sales', 'read']);
        $item = HarvestSale::visibleTo($request->user())->with('harvest.worker')->findOrFail($sale);
        $message = WhatsAppMessage::transporter($item);

        return view('admin.whatsapp-share', ['title' => 'Kontak Pengangkut', 'recipient' => $item->transporter_name ?? 'Pengangkut', 'phone' => $item->transporter_phone,
            'message' => $message, 'waUrl' => WhatsAppMessage::link($item->transporter_phone, $message), 'pdfUrl' => null,
            'backUrl' => route('sales-recap.index'), 'filename' => null]);
    }
}
