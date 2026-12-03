<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

test('api quotes returns sorted cheapest and fastest quotes with zone flags', function (): void {
    Http::fake([
        'https://api.goshippo.com/shipments/' => Http::response([
            'rates' => [
                [
                    'object_id' => 'rate_fast',
                    'provider' => 'DPD',
                    'servicelevel' => ['name' => 'DPD Next Day', 'token' => 'dpd_next_day'],
                    'estimated_days' => 1,
                    'amount' => '10.00',
                    'currency' => 'GBP',
                ],
                [
                    'object_id' => 'rate_cheap',
                    'provider' => 'Evri',
                    'servicelevel' => ['name' => 'Evri ParcelShop Drop-Off', 'token' => 'evri_dropoff'],
                    'estimated_days' => 3,
                    'amount' => '4.00',
                    'currency' => 'GBP',
                ],
            ],
        ], 200),
    ]);

    $response = $this->postJson('/api/quotes', [
        'from_postcode' => 'cv346uw',
        'to_postcode' => 'bt15gs',
        'weight_grams' => 1000,
        'length_cm' => 50,
        'width_cm' => 40,
        'height_cm' => 30,
    ]);

    $response->assertOk()
        ->assertJsonPath('from_postcode', 'CV34 6UW')
        ->assertJsonPath('to_postcode', 'BT1 5GS')
        ->assertJsonPath('billable_weight_grams', 12000)
        ->assertJsonPath('is_remote_zone', false)
        ->assertJsonPath('requires_customs', true)
        ->assertJsonPath('quotes.cheapest.0.rate_id', 'rate_cheap')
        ->assertJsonPath('quotes.fastest.0.rate_id', 'rate_fast');

    $remoteResponse = $this->postJson('/api/quotes', [
        'from_postcode' => 'CV34 6UW',
        'to_postcode' => 'IV1 1AA',
        'weight_grams' => 1500,
        'length_cm' => 20,
        'width_cm' => 20,
        'height_cm' => 10,
    ]);

    $remoteResponse->assertOk()
        ->assertJsonPath('is_remote_zone', true)
        ->assertJsonPath('requires_customs', false);
});

test('api quotes validates uk postcodes, weight, and dimensions', function (): void {
    $this->postJson('/api/quotes', [
        'from_postcode' => 'INVALID',
        'to_postcode' => 'M1 1AE',
        'weight_grams' => 50,
        'length_cm' => 200,
        'width_cm' => 20,
        'height_cm' => 10,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['from_postcode', 'weight_grams', 'length_cm']);
});

test('api quotes enforces 30 requests per minute rate limit with 429', function (): void {
    RateLimiter::clear('127.0.0.1');

    Http::fake([
        'https://api.goshippo.com/shipments/' => Http::response(['rates' => []], 200),
    ]);

    $payload = [
        'from_postcode' => 'CV34 6UW',
        'to_postcode' => 'M1 1AE',
        'weight_grams' => 1000,
        'length_cm' => 20,
        'width_cm' => 20,
        'height_cm' => 10,
    ];

    for ($i = 0; $i < 30; $i++) {
        $this->postJson('/api/quotes', $payload)->assertOk();
    }

    $this->postJson('/api/quotes', $payload)->assertTooManyRequests();
});
