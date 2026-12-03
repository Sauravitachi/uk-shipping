<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Services\CarrierQuoteService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function show(Request $request, Shipment $shipment): View
    {
        $shipment->load([
            'fromAddress',
            'toAddress',
            'trackingEvents' => fn ($query) => $query->orderBy('occurred_at'),
        ]);

        $steps = [
            'Order Placed',
            'Label Created',
            'In Transit',
            'Out for Delivery',
            'Delivered',
        ];

        $activeRank = match ($shipment->status) {
            ShipmentStatus::Draft => 0,
            ShipmentStatus::Paid => 1,
            ShipmentStatus::LabelGenerated => 2,
            ShipmentStatus::InTransit => 3,
            ShipmentStatus::OutForDelivery => 4,
            ShipmentStatus::Delivered => 5,
            ShipmentStatus::Failed => 2,
        };

        $user = $request->user();
        $canDownloadLabel = $user !== null
            && ($shipment->user_id === $user->id || $user->is_admin);

        return view('tracking.show', [
            'shipment' => $shipment,
            'steps' => $steps,
            'activeRank' => $activeRank,
            'formattedPrice' => CarrierQuoteService::formatPence((int) ($shipment->quoted_price_pence ?? 0)),
            'canDownloadLabel' => $canDownloadLabel,
        ]);
    }
}
