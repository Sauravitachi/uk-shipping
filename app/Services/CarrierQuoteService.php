<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\QuoteOptionData;
use InvalidArgumentException;

class CarrierQuoteService
{
    public function __construct(
        private readonly UkPostcodeLookupService $postcodes,
    ) {}

    /**
     * Format integer pence into a GBP string using integer division only.
     */
    public static function formatPence(int $pence): string
    {
        return sprintf('£%d.%02d', intdiv($pence, 100), $pence % 100);
    }

    /**
     * Fetch available UK multi-carrier quotes in integer pence.
     *
     * @return list<QuoteOptionData>
     */
    public function getQuotes(
        string $fromPostcode,
        string $toPostcode,
        int $weightGrams,
        int $lengthCm,
        int $widthCm,
        int $heightCm,
    ): array {
        if (! $this->postcodes->isValid($fromPostcode) || ! $this->postcodes->isValid($toPostcode)) {
            throw new InvalidArgumentException('Please enter valid UK postcodes for both origin and destination.');
        }

        // Volumetric weight in grams: (L * W * H cm^3) / 5
        $volumetricGrams = intdiv($lengthCm * $widthCm * $heightCm, 5);
        $billableGrams = max($weightGrams, $volumetricGrams, 100);
        $extraKilograms = max(0, intdiv($billableGrams - 1000 + 999, 1000));
        $northernIrelandSurcharge = $this->postcodes->requiresCustomsDeclaration($toPostcode) ? 150 : 0;

        return [
            new QuoteOptionData(
                id: 'freightline_hub_48',
                carrier: 'freightline',
                carrierName: 'Freightline',
                serviceName: 'Freightline UK Hub Drop-Off',
                dropoffType: 'drop_off',
                etaLabel: '1–2 Working Days',
                etaHours: 48,
                pricePence: 1495 + ($extraKilograms * 120) + $northernIrelandSurcharge,
                badge: 'Best Value',
            ),
            new QuoteOptionData(
                id: 'freightline_next_day_road',
                carrier: 'freightline',
                carrierName: 'Freightline',
                serviceName: 'Freightline UK Express Road',
                dropoffType: 'collection',
                etaLabel: 'Next Working Day',
                etaHours: 24,
                pricePence: 2495 + ($extraKilograms * 150) + $northernIrelandSurcharge,
                badge: '2-Hour Collection',
            ),
            new QuoteOptionData(
                id: 'freightline_dedicated_van',
                carrier: 'freightline',
                carrierName: 'Freightline',
                serviceName: 'Freightline Dedicated Same-Day Van',
                dropoffType: 'collection',
                etaLabel: 'Same-Day Direct',
                etaHours: 6,
                pricePence: 6900 + ($extraKilograms * 200) + $northernIrelandSurcharge,
            ),
            new QuoteOptionData(
                id: 'freightline_european_express',
                carrier: 'freightline',
                carrierName: 'Freightline',
                serviceName: 'Freightline European Express Road',
                dropoffType: 'collection',
                etaLabel: '24–48h UK & Europe',
                etaHours: 36,
                pricePence: 9500 + ($extraKilograms * 250) + $northernIrelandSurcharge,
            ),
            new QuoteOptionData(
                id: 'freightline_air_obc',
                carrier: 'freightline',
                carrierName: 'Freightline',
                serviceName: 'Freightline Air Freight & OBC',
                dropoffType: 'collection',
                etaLabel: 'Priority Next Flight',
                etaHours: 4,
                pricePence: 18500 + ($extraKilograms * 450) + $northernIrelandSurcharge,
            ),
        ];
    }

    /**
     * Find a specific quote option by ID for the given parcel specification.
     */
    public function findQuote(
        string $quoteId,
        string $fromPostcode,
        string $toPostcode,
        int $weightGrams,
        int $lengthCm,
        int $widthCm,
        int $heightCm,
    ): ?QuoteOptionData {
        foreach ($this->getQuotes($fromPostcode, $toPostcode, $weightGrams, $lengthCm, $widthCm, $heightCm) as $quote) {
            if ($quote->id === $quoteId) {
                return $quote;
            }
        }

        return null;
    }
}
