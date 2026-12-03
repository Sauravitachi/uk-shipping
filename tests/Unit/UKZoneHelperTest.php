<?php

declare(strict_types=1);

use App\Support\UKZoneHelper;

test('normalizes uk postcodes to uppercase with single inward space', function (): void {
    expect(UKZoneHelper::normalizePostcode('sw1a1aa'))->toBe('SW1A 1AA')
        ->and(UKZoneHelper::normalizePostcode('  cv34   6uw '))->toBe('CV34 6UW')
        ->and(UKZoneHelper::normalizePostcode('m11ae'))->toBe('M1 1AE');
});

test('validates standard uk postcodes', function (): void {
    expect(UKZoneHelper::isValidUkPostcode('SW1A 1AA'))->toBeTrue()
        ->and(UKZoneHelper::isValidUkPostcode('gir0aa'))->toBeTrue()
        ->and(UKZoneHelper::isValidUkPostcode('bt1 5gs'))->toBeTrue()
        ->and(UKZoneHelper::isValidUkPostcode('PA20 0AA'))->toBeTrue()
        ->and(UKZoneHelper::isValidUkPostcode('ZZ99 9ZZ'))->toBeFalse()
        ->and(UKZoneHelper::isValidUkPostcode('INVALID'))->toBeFalse()
        ->and(UKZoneHelper::isValidUkPostcode('12345'))->toBeFalse();
});

test('flags northern ireland bt postcodes as requiring customs', function (): void {
    expect(UKZoneHelper::requiresCustoms('bt1 5gs'))->toBeTrue()
        ->and(UKZoneHelper::requiresCustoms('BT48 6AA'))->toBeTrue()
        ->and(UKZoneHelper::requiresCustoms('B1 1AA'))->toBeFalse()
        ->and(UKZoneHelper::requiresCustoms('SW1A 1AA'))->toBeFalse();
});

test('flags highlands, islands, and crown dependencies as remote zones', function (): void {
    $remote = [
        'IV1 1AA',
        'HS1 2AA',
        'KW1 4AA',
        'ZE1 0AA',
        'PA20 0AA',
        'PA78 6AA',
        'PH17 2AA',
        'PH44 1AA',
        'IM1 1AA',
        'GY1 1AA',
        'JE1 1AA',
    ];

    foreach ($remote as $postcode) {
        expect(UKZoneHelper::isRemoteZone($postcode))->toBeTrue();
    }

    $standard = ['PA1 1AA', 'PA19 1AA', 'PH1 5AA', 'PH16 5AA', 'CV34 6UW', 'M1 1AE'];

    foreach ($standard as $postcode) {
        expect(UKZoneHelper::isRemoteZone($postcode))->toBeFalse();
    }
});
