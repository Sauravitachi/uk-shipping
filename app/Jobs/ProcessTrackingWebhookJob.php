<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\CarrierInterface;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class ProcessTrackingWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60, 300];

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly array $payload,
    ) {}

    public function handle(CarrierInterface $carrier): void
    {
        $parsed = $carrier->parseWebhook($this->payload);
        $trackingNumber = $parsed['tracking_number'];

        if ($trackingNumber === '') {
            return;
        }

        DB::transaction(function () use ($parsed, $trackingNumber): void {
            $shipment = Shipment::query()
                ->where('tracking_number', $trackingNumber)
                ->lockForUpdate()
                ->first();

            if (! $shipment) {
                return;
            }

            $newStatus = $parsed['status'];
            $occurredAt = Carbon::parse($parsed['occurred_at'])
                ->timezone((string) config('app.timezone', 'Europe/London'));

            $duplicateExists = TrackingEvent::query()
                ->where('shipment_id', $shipment->id)
                ->where('status', $newStatus->value)
                ->where('occurred_at', $occurredAt)
                ->exists();

            if (! $duplicateExists) {
                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'status' => $newStatus->value,
                    'location' => $parsed['location'],
                    'raw_payload' => $this->payload,
                    'occurred_at' => $occurredAt,
                ]);
            }

            if ($this->shouldTransition($shipment->status, $newStatus)) {
                $shipment->update([
                    'status' => $newStatus,
                ]);
            }
        });
    }

    private function shouldTransition(ShipmentStatus $current, ShipmentStatus $next): bool
    {
        if ($current === ShipmentStatus::Delivered) {
            return false;
        }

        if ($next === ShipmentStatus::Failed) {
            return true;
        }

        return $this->rank($next) >= $this->rank($current);
    }

    private function rank(ShipmentStatus $status): int
    {
        return match ($status) {
            ShipmentStatus::Draft => 0,
            ShipmentStatus::Paid => 1,
            ShipmentStatus::LabelGenerated => 2,
            ShipmentStatus::InTransit => 3,
            ShipmentStatus::OutForDelivery => 4,
            ShipmentStatus::Delivered => 5,
            ShipmentStatus::Failed => 2,
        };
    }
}
