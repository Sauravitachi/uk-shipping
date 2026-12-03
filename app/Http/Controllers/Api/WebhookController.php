<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\ShipmentStatus;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateShippingLabelJob;
use App\Jobs\ProcessTrackingWebhookJob;
use App\Models\Shipment;
use App\Models\WebhookLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

class WebhookController extends Controller
{
    public function stripe(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $signature = (string) $request->header('Stripe-Signature', '');
        $secret = (string) config('services.stripe.webhook_secret', '');

        try {
            $event = Webhook::constructEvent($payload, $signature, $secret);
        } catch (UnexpectedValueException|SignatureVerificationException) {
            return response()->json(['message' => 'Invalid Stripe webhook signature.'], 400);
        }

        if (WebhookLog::query()->where('event_id', $event->id)->exists()) {
            return response()->json(['status' => 'duplicate']);
        }

        DB::transaction(function () use ($event): void {
            WebhookLog::create([
                'provider' => 'stripe',
                'event_id' => $event->id,
                'payload' => $event->toArray(),
                'processed_at' => now(),
            ]);

            if ($event->type !== 'payment_intent.succeeded') {
                return;
            }

            $paymentIntent = $event->data->object;
            $metadata = $paymentIntent->metadata ?? null;
            $shipmentId = is_object($metadata) ? ($metadata->shipment_id ?? null) : ($metadata['shipment_id'] ?? null);
            $orderRef = is_object($metadata) ? ($metadata->order_ref ?? null) : ($metadata['order_ref'] ?? null);

            $shipment = Shipment::query()
                ->when($shipmentId !== null, fn ($query) => $query->where('id', (int) $shipmentId))
                ->when($shipmentId === null && $orderRef !== null, fn ($query) => $query->where('order_ref', (string) $orderRef))
                ->lockForUpdate()
                ->first();

            if (! $shipment || $shipment->status !== ShipmentStatus::Draft) {
                return;
            }

            $shipment->update([
                'status' => ShipmentStatus::Paid,
                'stripe_payment_intent_id' => (string) ($paymentIntent->id ?? $shipment->stripe_payment_intent_id),
            ]);

            GenerateShippingLabelJob::dispatch($shipment->id)
                ->onQueue('labels')
                ->afterCommit();
        });

        return response()->json(['status' => 'ok']);
    }

    public function carrier(Request $request): JsonResponse
    {
        $rawPayload = $request->getContent();
        $secret = (string) config('services.shippo.webhook_secret', '');
        $providedHmac = (string) $request->header('X-Carrier-Signature', '');
        $providedSharedSecret = (string) $request->header('X-Carrier-Secret', '');

        if ($secret !== '') {
            $expectedHmac = hash_hmac('sha256', $rawPayload, $secret);
            $validHmac = $providedHmac !== '' && hash_equals($expectedHmac, $providedHmac);
            $validShared = $providedSharedSecret !== '' && hash_equals($secret, $providedSharedSecret);

            if (! $validHmac && ! $validShared) {
                return response()->json(['message' => 'Invalid carrier webhook signature.'], 400);
            }
        }

        /** @var array<string, mixed> $payload */
        $payload = $request->json()->all();
        $eventId = trim((string) ($payload['event_id'] ?? data_get($payload, 'data.tracking_status.object_id') ?? ''));
        if ($eventId === '') {
            $eventId = hash('sha256', $rawPayload);
        }

        if (WebhookLog::query()->where('event_id', $eventId)->exists()) {
            return response()->json(['status' => 'duplicate']);
        }

        DB::transaction(function () use ($eventId, $payload): void {
            WebhookLog::create([
                'provider' => 'shippo',
                'event_id' => $eventId,
                'payload' => $payload,
                'processed_at' => now(),
            ]);

            ProcessTrackingWebhookJob::dispatch($payload)
                ->onQueue('webhooks')
                ->afterCommit();
        });

        return response()->json(['status' => 'ok']);
    }
}
