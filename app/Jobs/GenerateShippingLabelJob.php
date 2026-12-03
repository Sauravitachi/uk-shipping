<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\CarrierInterface;
use App\Enums\ShipmentStatus;
use App\Events\LabelGenerationFailed;
use App\Mail\ShipmentLabelReadyMail;
use App\Models\Shipment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class GenerateShippingLabelJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60, 300];

    public function __construct(
        public readonly int $shipmentId,
    ) {}

    public function handle(CarrierInterface $carrier): void
    {
        $lock = Cache::lock("label_purchase:{$this->shipmentId}", 30);

        if (! $lock->get()) {
            return;
        }

        try {
            $shipment = Shipment::with('user')->find($this->shipmentId);

            if (! $shipment || $shipment->status !== ShipmentStatus::Paid) {
                return;
            }

            $purchase = $carrier->purchaseLabel($shipment);
            $pdfBytes = Http::timeout(10)
                ->get($purchase['label_url'])
                ->throw()
                ->body();

            $s3Path = "labels/{$shipment->order_ref}.pdf";
            Storage::disk('s3')->put($s3Path, $pdfBytes, 'private');

            $shipment->update([
                'tracking_number' => $purchase['tracking_number'],
                'label_s3_path' => $s3Path,
                'status' => ShipmentStatus::LabelGenerated,
            ]);

            try {
                $signedUrl = Storage::disk('s3')->temporaryUrl($s3Path, now()->addHours(24));
            } catch (RuntimeException) {
                $signedUrl = route('labels.download', $shipment);
            }

            if ($shipment->user?->email) {
                Mail::to($shipment->user->email)->queue(
                    new ShipmentLabelReadyMail($shipment, $signedUrl)
                );
            }
        } finally {
            $lock->release();
        }
    }

    public function failed(Throwable $exception): void
    {
        $shipment = Shipment::find($this->shipmentId);

        if ($shipment) {
            $shipment->update([
                'status' => ShipmentStatus::Failed,
            ]);
        }

        $orderRef = $shipment?->order_ref ?? "shipment-{$this->shipmentId}";

        Log::critical('Shipping label generation failed after retries.', [
            'order_ref' => $orderRef,
            'error' => $exception->getMessage(),
        ]);

        LabelGenerationFailed::dispatch($orderRef, $exception->getMessage());
    }
}
