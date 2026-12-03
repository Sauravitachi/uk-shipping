<?php

declare(strict_types=1);

use App\Support\RateCalculator;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

uses(TestCase::class);

test('computes billable weight using volumetric divisor when volumetric exceeds actual', function (): void {
    // 50 * 40 * 30 = 60,000 cm^3 -> 60,000 / 5000 = 12 kg = 12,000 g
    expect(RateCalculator::billableWeightGrams(1000, 50, 40, 30))->toBe(12000)
        ->and(RateCalculator::billableWeightGrams(15000, 20, 20, 20))->toBe(15000);
});

test('applies configured flat and percentage margin in integer pence', function (): void {
    Config::set('shipping.margin.flat_pence', 150);
    Config::set('shipping.margin.percentage_bps', 1200);

    // 1000p + 12% (120p) + 150p = 1270p
    expect(RateCalculator::applyMarginPence(1000))->toBe(1270);

    // 495p * 1200 bps = 594000; (594000 + 5000) / 10000 = 59p -> 495 + 59 + 150 = 704p
    expect(RateCalculator::applyMarginPence(495))->toBe(704);
});
