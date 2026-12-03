<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\ShippingLabelService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ShippingLabelController extends Controller
{
    /**
     * Download the PDF shipping label for an authorized shipment.
     */
    public function __invoke(Request $request, Shipment $shipment, ShippingLabelService $labels): Response
    {
        $user = $request->user();

        if (! $user || ($shipment->user_id !== $user->id && ! $user->is_admin)) {
            abort(403);
        }

        $pdf = $labels->renderPdf($shipment);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="freightline-label-'.$shipment->order_ref.'.pdf"',
        ]);
    }
}
