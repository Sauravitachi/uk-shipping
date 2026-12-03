<?php

declare(strict_types=1);

use App\Enums\ShipmentStatus;
use App\Models\Address;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Models\WebhookLog;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

test('shipment generates order_ref and idempotency_key uuids automatically', function (): void {
    $user = User::factory()->create();
    $from = Address::factory()->for($user)->create();
    $to = Address::factory()->for($user)->create();

    $shipment = Shipment::create([
        'user_id' => $user->id,
        'from_address_id' => $from->id,
        'to_address_id' => $to->id,
        'weight_grams' => 1500,
        'length_cm' => 30,
        'width_cm' => 20,
        'height_cm' => 15,
        'quoted_price_pence' => 599,
    ]);

    expect(Str::isUuid($shipment->order_ref))->toBeTrue()
        ->and(Str::isUuid($shipment->idempotency_key))->toBeTrue()
        ->and($shipment->getRouteKeyName())->toBe('order_ref')
        ->and($shipment->quoted_price_pence)->toBeInt()->toBe(599)
        ->and($shipment->status)->toBe(ShipmentStatus::Draft);
});

test('shipment status casts all backed enum cases', function (): void {
    foreach (ShipmentStatus::cases() as $status) {
        $shipment = Shipment::factory()->create(['status' => $status]);

        expect($shipment->fresh()->status)->toBe($status);
    }
});

test('model relationships connect users, addresses, shipments, and tracking events', function (): void {
    $user = User::factory()->create();
    $fromAddress = Address::factory()->for($user)->create();
    $toAddress = Address::factory()->for($user)->create();

    $shipment = Shipment::factory()->create([
        'user_id' => $user->id,
        'from_address_id' => $fromAddress->id,
        'to_address_id' => $toAddress->id,
    ]);

    $event = TrackingEvent::factory()->for($shipment)->create([
        'status' => ShipmentStatus::OutForDelivery->value,
        'location' => 'London Depot',
    ]);

    expect($user->addresses)->toHaveCount(2)
        ->and($user->shipments)->toHaveCount(1)
        ->and($fromAddress->user->is($user))->toBeTrue()
        ->and($fromAddress->outgoingShipments->first()->is($shipment))->toBeTrue()
        ->and($toAddress->incomingShipments->first()->is($shipment))->toBeTrue()
        ->and($shipment->user->is($user))->toBeTrue()
        ->and($shipment->fromAddress->is($fromAddress))->toBeTrue()
        ->and($shipment->toAddress->is($toAddress))->toBeTrue()
        ->and($shipment->trackingEvents->first()->is($event))->toBeTrue()
        ->and($event->shipment->is($shipment))->toBeTrue()
        ->and($event->raw_payload)->toBeArray()
        ->and($event->occurred_at)->not->toBeNull();
});

test('deleting a shipment cascades to its tracking events', function (): void {
    $shipment = Shipment::factory()->create();
    $event = TrackingEvent::factory()->for($shipment)->create();

    $shipment->delete();

    expect(TrackingEvent::find($event->id))->toBeNull();
});

test('shipment idempotency_key enforces uniqueness at the database level', function (): void {
    $idempotencyKey = (string) Str::uuid();

    Shipment::factory()->create(['idempotency_key' => $idempotencyKey]);

    expect(fn () => Shipment::factory()->create(['idempotency_key' => $idempotencyKey]))
        ->toThrow(QueryException::class);
});

test('webhook log event_id enforces uniqueness and casts payload and processed_at', function (): void {
    $eventId = 'evt_unique_123456';

    $log = WebhookLog::factory()->processed()->create([
        'provider' => 'stripe',
        'event_id' => $eventId,
        'payload' => ['amount_pence' => 1299],
    ]);

    expect($log->fresh()->payload)->toBe(['amount_pence' => 1299])
        ->and($log->fresh()->processed_at)->not->toBeNull();

    expect(fn () => WebhookLog::factory()->create(['event_id' => $eventId]))
        ->toThrow(QueryException::class);
});
