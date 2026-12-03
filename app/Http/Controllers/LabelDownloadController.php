<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Shipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class LabelDownloadController extends Controller
{
    /**
     * Redirect an authorized user to a short-lived (5-minute) S3 signed URL for the label PDF.
     */
    public function __invoke(Shipment $shipment): RedirectResponse
    {
        $path = $shipment->label_s3_path;

        if (! is_string($path) || $path === '') {
            abort(404, 'Shipping label is not yet available.');
        }

        $signedUrl = Storage::disk('s3')->temporaryUrl($path, now()->addMinutes(5));

        return redirect()->away($signedUrl);
    }
}
