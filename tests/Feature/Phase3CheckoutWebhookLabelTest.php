<?php

declare(strict_types=1);

use App\Enums\ShipmentStatus;
use App\Jobs\GenerateShippingLabelJob;
use App\Jobs\ProcessTrackingWebhookJob;
use App\Mail\ShipmentLabelReadyMail;
use App\Models\Address;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Models\WebhookLog;
use App\Services\StripePaymentService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;

test('checkout locks price server-side, creates draft shipment and gbp payment intent, and enforces bt customs', function (): void {
    Http::fake([
        'https://api.goshippo.com/shipments/' => Http::response([
            'rates' => [
                [
                    'object_id' => 'rate_fl_road_24',
                    'provider' => 'Freightline',
                    'servicelevel' => ['name' => 'Freightline UK Express Road', 'token' => 'fl_road_24'],
                    'estimated_days' => 1,
                    'amount' => '10.00',
                    'currency' => 'GBP',
                ],
            ],
        ], 200),
    ]);

    Config::set('shipping.margin.flat_pence', 150);
    Config::set('shipping.margin.percentage_bps', 1000);
    // 1000p + 10% (100p) + 150p = 1250p

    $user = User::factory()->create();

    $this->mock(StripePaymentService::class, function (MockInterface $mock): void {
        $mock->shouldReceive('createPaymentIntent')
            ->once()
            ->withArgs(function (Shipment $shipment): bool {
                return $shipment->quoted_price_pence === 1250
                    && $shipment->status === ShipmentStatus::Draft;
            })
            ->andReturn([
                'id' => 'pi_test_12345',
                'client_secret' => 'pi_test_12345_secret_abc',
            ]);
    });

    $basePayload = [
        'from_address' => [
            'full_name' => 'Alex Taylor',
            'phone' => '07700900123',
            'line_1' => 'Unit 4, Warwick Technology Park',
            'city' => 'Warwick',
            'postcode' => 'CV34 6UW',
        ],
        'to_address' => [
            'full_name' => 'Liam Byrne',
            'phone' => '07700900456',
            'line_1' => '14 Donegall Square West',
            'city' => 'Belfast',
            'postcode' => 'BT1 5GS',
        ],
        'rate_id' => 'rate_fl_road_24',
        'carrier' => 'Freightline',
        'service_name' => 'Freightline UK Express Road',
        'weight_grams' => 1500,
        'length_cm' => 20,
        'width_cm' => 20,
        'height_cm' => 10,
        // Malicious spoofed client price must be ignored
        'quoted_price_pence' => 1,
        'amount' => 1,
    ];

    // Enforces customs fields when destination postcode starts with BT
    $this->actingAs($user)
        ->postJson('/api/checkout', $basePayload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['customs_description', 'customs_value_pence']);

    $validPayload = array_merge($basePayload, [
        'customs_description' => 'Automotive sensor parts',
        'customs_value_pence' => 8500,
    ]);

    $response = $this->actingAs($user)
        ->postJson('/api/checkout', $validPayload);

    $response->assertCreated()
        ->assertJsonPath('amount_pence', 1250)
        ->assertJsonPath('currency', 'gbp')
        ->assertJsonPath('client_secret', 'pi_test_12345_secret_abc');

    $shipment = Shipment::query()->where('order_ref', $response->json('order_ref'))->first();

    expect($shipment)->not->toBeNull()
        ->and($shipment->status)->toBe(ShipmentStatus::Draft)
        ->and($shipment->quoted_price_pence)->toBe(1250)
        ->and($shipment->stripe_payment_intent_id)->toBe('pi_test_12345')
        ->and($shipment->customs_description)->toBe('Automotive sensor parts')
        ->and($shipment->customs_value_pence)->toBe(8500);
});

test('stripe webhook rejects bad signatures, deduplicates event_id, marks shipment paid, and dispatches label job', function (): void {
    Queue::fake();

    $secret = 'whsec_test_stripe_secret';
    Config::set('services.stripe.webhook_secret', $secret);

    $shipment = Shipment::factory()->create([
        'status' => ShipmentStatus::Draft,
        'quoted_price_pence' => 1250,
    ]);

    $eventPayload = json_encode([
        'id' => 'evt_stripe_001',
        'object' => 'event',
        'type' => 'payment_intent.succeeded',
        'data' => [
            'object' => [
                'id' => 'pi_test_999',
                'object' => 'payment_intent',
                'metadata' => [
                    'shipment_id' => (string) $shipment->id,
                    'order_ref' => $shipment->order_ref,
                ],
            ],
        ],
    ], JSON_THROW_ON_ERROR);

    // Reject bad signature
    $this->call('POST', '/api/webhooks/stripe', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => 't=12345,v1=bad_signature',
    ], $eventPayload)->assertStatus(400);

    Queue::assertNothingPushed();

    // Valid signature
    $timestamp = time();
    $sig = hash_hmac('sha256', "{$timestamp}.{$eventPayload}", $secret);
    $header = "t={$timestamp},v1={$sig}";

    $this->call('POST', '/api/webhooks/stripe', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => $header,
    ], $eventPayload)->assertOk()->assertJsonPath('status', 'ok');

    expect($shipment->fresh()->status)->toBe(ShipmentStatus::Paid)
        ->and(WebhookLog::where('event_id', 'evt_stripe_001')->exists())->toBeTrue();

    Queue::assertPushedOn('labels', GenerateShippingLabelJob::class, function (GenerateShippingLabelJob $job) use ($shipment): bool {
        return $job->shipmentId === $shipment->id;
    });

    // Duplicate event_id returns 200 and does NOT dispatch another job
    $this->call('POST', '/api/webhooks/stripe', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => $header,
    ], $eventPayload)->assertOk()->assertJsonPath('status', 'duplicate');

    Queue::assertPushed(GenerateShippingLabelJob::class, 1);
});

test('generate shipping label job purchases label idempotently, saves to private s3, queues email, and skips if already generated', function (): void {
    Storage::fake('s3');
    Mail::fake();

    Storage::disk('s3')->buildTemporaryUrlsUsing(
        fn (string $path, DateTimeInterface $expiration): string => 'https://s3.eu-west-2.amazonaws.com/signed/'.$path
    );

    Http::fake([
        'https://api.goshippo.com/transactions/' => Http::response([
            'object_id' => 'tx_123',
            'status' => 'SUCCESS',
            'tracking_number' => 'FL998877665GB',
            'label_url' => 'https://labels.example.test/sample.pdf',
        ], 200),
        'https://labels.example.test/sample.pdf' => Http::response('%PDF-1.4 sample binary', 200),
    ]);

    $shipment = Shipment::factory()->paid()->create([
        'rate_id' => 'rate_fl_road_24',
        'tracking_number' => null,
        'label_s3_path' => null,
    ]);

    $job = new GenerateShippingLabelJob($shipment->id);
    app()->call([$job, 'handle']);

    $shipment->refresh();
    $expectedPath = "labels/{$shipment->order_ref}.pdf";

    expect($shipment->status)->toBe(ShipmentStatus::LabelGenerated)
        ->and($shipment->tracking_number)->toBe('FL998877665GB')
        ->and($shipment->label_s3_path)->toBe($expectedPath);

    Storage::disk('s3')->assertExists($expectedPath);
    expect(Storage::disk('s3')->get($expectedPath))->toBe('%PDF-1.4 sample binary')
        ->and(config('filesystems.disks.s3.visibility'))->toBe('private');

    Mail::assertQueued(ShipmentLabelReadyMail::class, function (ShipmentLabelReadyMail $mail) use ($shipment): bool {
        return $mail->shipment->is($shipment)
            && str_contains($mail->labelSignedUrl, $shipment->order_ref);
    });

    // Running again when already LabelGenerated should skip HTTP calls completely
    app()->call([$job, 'handle']);
    Http::assertSentCount(2);

    // Calling failed() marks shipment as Failed
    $job->failed(new RuntimeException('Upstream error'));
    expect($shipment->fresh()->status)->toBe(ShipmentStatus::Failed);
});

test('carrier webhook verifies signature, dispatches tracking job, and updates tracking events and status', function (): void {
    Queue::fake();

    $secret = 'shippo_wh_secret';
    Config::set('services.shippo.webhook_secret', $secret);

    $shipment = Shipment::factory()->labelGenerated()->create([
        'tracking_number' => 'FL112233445GB',
    ]);

    $payload = [
        'event_id' => 'evt_track_001',
        'data' => [
            'tracking_number' => 'FL112233445GB',
            'tracking_status' => [
                'object_id' => 'evt_track_001',
                'status' => 'OUT_FOR_DELIVERY',
                'status_date' => '2026-12-03T10:15:00Z',
                'location' => [
                    'city' => 'Birmingham',
                    'country' => 'GB',
                ],
            ],
        ],
    ];

    $raw = json_encode($payload, JSON_THROW_ON_ERROR);
    $validHmac = hash_hmac('sha256', $raw, $secret);

    // Invalid signature rejected with 400
    $this->call('POST', '/api/webhooks/carrier', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_CARRIER_SIGNATURE' => 'invalid',
    ], $raw)->assertStatus(400);

    // Valid signature accepted and dispatched on webhooks queue
    $this->call('POST', '/api/webhooks/carrier', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_CARRIER_SIGNATURE' => $validHmac,
    ], $raw)->assertOk()->assertJsonPath('status', 'ok');

    Queue::assertPushedOn('webhooks', ProcessTrackingWebhookJob::class);

    // Execute job directly and verify deduplication
    $job = new ProcessTrackingWebhookJob($payload);
    app()->call([$job, 'handle']);
    app()->call([$job, 'handle']);

    expect($shipment->fresh()->status)->toBe(ShipmentStatus::OutForDelivery)
        ->and(TrackingEvent::where('shipment_id', $shipment->id)->count())->toBe(1);

    $event = TrackingEvent::where('shipment_id', $shipment->id)->first();
    expect($event?->location)->toBe('Birmingham, GB');
});

test('public tracking page hides internal id and s3 path while showing london timestamps', function (): void {
    $from = Address::factory()->create(['postcode' => 'CV34 6UW']);
    $to = Address::factory()->create(['postcode' => 'M1 1AE']);

    $shipment = Shipment::factory()->labelGenerated()->create([
        'id' => 98765,
        'from_address_id' => $from->id,
        'to_address_id' => $to->id,
        'service_name' => 'Freightline UK Express Road',
        'label_s3_path' => 'labels/secret-internal-s3-path.pdf',
    ]);

    TrackingEvent::factory()->for($shipment)->create([
        'status' => ShipmentStatus::InTransit->value,
        'location' => 'Warwick Hub',
        'occurred_at' => Carbon::create(2026, 7, 1, 12, 0, 0, 'UTC')->timezone('Europe/London'),
    ]);

    $this->get(route('track.show', $shipment))
        ->assertOk()
        ->assertSee($shipment->order_ref)
        ->assertSee('Warwick Hub')
        ->assertSee('01/07/2026 13:00')
        ->assertDontSee('secret-internal-s3-path.pdf')
        ->assertDontSee('98765');
});
