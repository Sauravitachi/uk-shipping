<?php

declare(strict_types=1);

namespace App\Support;

class RateCalculator
{
    /**
     * Compute billable weight in grams as max(actualGrams, volumetricGrams) using (L * W * H) / 5000 kg.
     */
    public static function billableWeightGrams(int $actualGrams, int $l, int $w, int $h): int
    {
        $divisor = max(1, (int) config('shipping.volumetric_divisor', 5000));
        $volumeCubicCm = max(0, $l) * max(0, $w) * max(0, $h);
        $volumetricGrams = $volumeCubicCm > 0
            ? intdiv(($volumeCubicCm * 1000) + ($divisor - 1), $divisor)
            : 0;

        return max($actualGrams, $volumetricGrams);
    }

    /**
     * Apply configured flat + basis-points margin to a carrier cost in integer pence.
     */
    public static function applyMarginPence(int $carrierCostPence): int
    {
        $flatPence = (int) config('shipping.margin.flat_pence', 150);
        $percentageBps = (int) config('shipping.margin.percentage_bps', 1200);
        $percentageMarkupPence = intdiv(($carrierCostPence * $percentageBps) + 5000, 10000);

        return max(0, $carrierCostPence + $percentageMarkupPence + $flatPence);
    }
}
