<?php

declare(strict_types=1);

use App\DTOs\AddressLookupDTO;
use App\DTOs\QuoteRequestDTO;
use App\Exceptions\InvalidPostcodeException;
use App\Services\PostcodeService;
use App\Services\ShippoCarrierService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

test('postcode service caches ideal postcodes results and skips repeat http calls', function (): void {
    Http::fake([
        'https://api.ideal-postcodes.co.uk/v1/postcodes/*' => Http::response([
            'code' => 2000,
            'message' => 'Success',
            'result' => [
                [
                    'line_1' => '10 Downing Street',
                    'line_2' => '',
                    'post_town' => 'LONDON',
                    'county' => 'Greater London',
                    'postcode' => 'SW1A 1AA',
                ],
            ],
        ], 200),
    ]);

    $service = app(PostcodeService::class);

    $first = $service->lookup('sw1a1aa');
    $second = $service->lookup('SW1A 1AA');

    expect($first)->toHaveCount(1)
        ->and($first[0])->toBeInstanceOf(AddressLookupDTO::class)
        ->and($first[0]->line1)->toBe('10 Downing Street')
        ->and($first[0]->postcode)->toBe('SW1A 1AA')
        ->and($second)->toHaveCount(1)
        ->and(Cache::store((string) config('shipping.cache_store'))->has('paf:SW1A 1AA'))->toBeTrue();

    Http::assertSentCount(1);
});

test('postcode service throws InvalidPostcodeException on invalid syntax or 404', function (): void {
    Http::fake([
        'https://api.ideal-postcodes.co.uk/v1/postcodes/*' => Http::response([
            'code' => 4040,
            'message' => 'Postcode Not Found',
        ], 404),
    ]);

    $service = app(PostcodeService::class);

    expect(fn () => $service->lookup('INVALID'))->toThrow(InvalidPostcodeException::class);
    Http::assertSentCount(0);

    expect(fn () => $service->lookup('SW1A 1AA'))->toThrow(InvalidPostcodeException::class);
    Http::assertSentCount(1);
});

test('shippo carrier service normalizes integer pence, applies margin, and caches quotes', function (): void {
    Config::set('shipping.margin.flat_pence', 150);
    Config::set('shipping.margin.percentage_bps', 1000);

    Http::fake([
        'https://api.goshippo.com/shipments/' => Http::response([
            'rates' => [
                [
                    'object_id' => 'rate_rm_24',
                    'provider' => 'Royal Mail',
                    'servicelevel' => [
                        'name' => 'Tracked 24',
                        'token' => 'royal_mail_tracked_24',
                    ],
                    'estimated_days' => 1,
                    'amount' => '5.00',
                    'currency' => 'GBP',
                ],
                [
                    'object_id' => 'rate_evri_drop',
                    'provider' => 'Evri',
                    'servicelevel' => [
                        'name' => 'ParcelShop Drop-Off',
                        'token' => 'evri_parcelshop_dropoff',
                    ],
                    'estimated_days' => 3,
                    'amount' => '3.00',
                    'currency' => 'GBP',
                ],
            ],
        ], 200),
    ]);

    $service = app(ShippoCarrierService::class);
    $request = new QuoteRequestDTO('cv346uw', 'm11ae', 1000, 50, 40, 30);

    $first = $service->getRates($request);
    $second = $service->getRates($request);

    expect($first)->toHaveCount(2)
        ->and($first[0]->carrierCostPence)->toBe(500)
        ->and($first[0]->customerPricePence)->toBe(700) // 500 + 50 (10%) + 150
        ->and($first[0]->dropoffOrCollection)->toBe('collection')
        ->and($first[1]->carrierCostPence)->toBe(300)
        ->and($first[1]->customerPricePence)->toBe(480) // 300 + 30 (10%) + 150
        ->and($first[1]->dropoffOrCollection)->toBe('drop_off')
        ->and($second)->toHaveCount(2)
        ->and(Cache::store((string) config('shipping.cache_store'))->has('quotes:CV34 6UW:M1 1AE:12000:50x40x30'))->toBeTrue();

    Http::assertSentCount(1);
});

test('shippo carrier service gracefully handles 500 errors and timeouts', function (): void {
    Http::fake([
        'https://api.goshippo.com/shipments/' => Http::sequence()
            ->push(['error' => 'upstream down'], 503)
            ->whenEmpty(fn () => throw new ConnectionException('cURL timeout')),
    ]);

    $service = app(ShippoCarrierService::class);

    $from503 = $service->getRates(new QuoteRequestDTO('CV34 6UW', 'M1 1AE', 1000, 20, 20, 10));
    $fromTimeout = $service->getRates(new QuoteRequestDTO('CV34 6UW', 'EH1 1YZ', 1000, 20, 20, 10));

    expect($from503)->toBe([])
        ->and($fromTimeout)->toBe([]);
});
