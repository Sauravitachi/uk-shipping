<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\CarrierInterface;
use App\DTOs\CarrierQuoteDTO;
use App\DTOs\QuoteRequestDTO;
use App\Models\Shipment;
use App\Support\RateCalculator;
use App\Support\UKZoneHelper;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use LogicException;
use Throwable;

class ShippoCarrierService implements CarrierInterface
{
    /**
     * Fetch multi-carrier rates from Shippo with a strict <= 3s timeout and 15-minute caching.
     *
     * @return list<CarrierQuoteDTO>
     */
    public function getRates(QuoteRequestDTO $request): array
    {
        $from = UKZoneHelper::normalizePostcode($request->fromPostcode);
        $to = UKZoneHelper::normalizePostcode($request->toPostcode);
        $billableGrams = RateCalculator::billableWeightGrams(
            $request->weightGrams,
            $request->lengthCm,
            $request->widthCm,
            $request->heightCm,
        );

        $cacheStore = Cache::store((string) config('shipping.cache_store', 'redis'));
        $dimensionsKey = "{$request->lengthCm}x{$request->widthCm}x{$request->heightCm}";
        $cacheKey = "quotes:{$from}:{$to}:{$billableGrams}:{$dimensionsKey}";
        $staleCacheKey = "quotes:stale:{$from}:{$to}:{$billableGrams}:{$dimensionsKey}";

        /** @var list<CarrierQuoteDTO>|null $cached */
        $cached = $cacheStore->get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $baseUrl = rtrim((string) config('services.shippo.base_url', 'https://api.goshippo.com'), '/');
        $apiKey = (string) config('services.shippo.key', '');
        $timeoutSeconds = min(3, max(1, (int) config('services.shippo.timeout_seconds', 3)));

        try {
            $response = Http::timeout($timeoutSeconds)
                ->withHeaders([
                    'Authorization' => 'ShippoToken '.$apiKey,
                ])
                ->acceptJson()
                ->post($baseUrl.'/shipments/', [
                    'address_from' => [
                        'zip' => $from,
                        'country' => 'GB',
                    ],
                    'address_to' => [
                        'zip' => $to,
                        'country' => 'GB',
                    ],
                    'parcels' => [
                        [
                            'length' => (string) $request->lengthCm,
                            'width' => (string) $request->widthCm,
                            'height' => (string) $request->heightCm,
                            'distance_unit' => 'cm',
                            'weight' => (string) $billableGrams,
                            'mass_unit' => 'g',
                        ],
                    ],
                    'async' => false,
                ]);
        } catch (Throwable $exception) {
            Log::warning('Shippo rates request failed due to transport error or timeout.', [
                'from' => $from,
                'to' => $to,
                'billable_grams' => $billableGrams,
                'error' => $exception->getMessage(),
            ]);

            /** @var list<CarrierQuoteDTO>|null $fallback */
            $fallback = $cacheStore->get($staleCacheKey);

            return is_array($fallback) ? $fallback : [];
        }

        if ($response->failed()) {
            Log::warning('Shippo rates API returned non-success status.', [
                'from' => $from,
                'to' => $to,
                'billable_grams' => $billableGrams,
                'status' => $response->status(),
            ]);

            /** @var list<CarrierQuoteDTO>|null $fallback */
            $fallback = $cacheStore->get($staleCacheKey);

            return is_array($fallback) ? $fallback : [];
        }

        $rawRates = $response->json('rates');
        if (! is_array($rawRates)) {
            return [];
        }

        $quotes = [];
        foreach ($rawRates as $rate) {
            if (! is_array($rate)) {
                continue;
            }

            $rateId = trim((string) ($rate['object_id'] ?? ''));
            $amount = trim((string) ($rate['amount'] ?? ''));
            $currency = strtoupper(trim((string) ($rate['currency'] ?? 'GBP')));

            if ($rateId === '' || $amount === '' || $currency !== 'GBP') {
                continue;
            }

            $carrierCostPence = $this->parseAmountToPence($amount);
            if ($carrierCostPence <= 0) {
                continue;
            }

            $serviceLevel = is_array($rate['servicelevel'] ?? null) ? $rate['servicelevel'] : [];
            $serviceName = trim((string) ($serviceLevel['name'] ?? $rate['service_name'] ?? 'Standard Service'));
            $serviceToken = strtolower((string) ($serviceLevel['token'] ?? ''));
            $carrier = trim((string) ($rate['provider'] ?? 'Unknown Carrier'));
            $estimatedDays = max(1, (int) ($rate['estimated_days'] ?? 2));

            $dropoffOrCollection = $this->resolveDropoffOrCollection($rate, $serviceName, $serviceToken);

            $quotes[] = new CarrierQuoteDTO(
                carrier: $carrier,
                serviceName: $serviceName,
                rateId: $rateId,
                dropoffOrCollection: $dropoffOrCollection,
                estimatedDays: $estimatedDays,
                carrierCostPence: $carrierCostPence,
                customerPricePence: RateCalculator::applyMarginPence($carrierCostPence),
            );
        }

        if ($quotes !== []) {
            $ttl = (int) config('shipping.quotes_cache_ttl_seconds', 60 * 15);
            $cacheStore->put($cacheKey, $quotes, $ttl);
            $cacheStore->put($staleCacheKey, $quotes, 60 * 60 * 24);
        }

        return $quotes;
    }

    /**
     * {@inheritDoc}
     */
    public function purchaseLabel(Shipment $shipment, string $rateId): array
    {
        throw new LogicException('Label purchase is scheduled for Phase 3.');
    }

    /**
     * {@inheritDoc}
     */
    public function parseWebhook(array $payload, ?string $signature = null): array
    {
        throw new LogicException('Webhook parsing is scheduled for Phase 3.');
    }

    /**
     * Convert a decimal GBP string (e.g. "4.95") into integer pence without float arithmetic.
     */
    private function parseAmountToPence(string $amount): int
    {
        if (preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $amount, $matches) !== 1) {
            return 0;
        }

        $pounds = (int) $matches[1];
        $penceDigits = str_pad($matches[2] ?? '0', 2, '0', STR_PAD_RIGHT);

        return ($pounds * 100) + (int) $penceDigits;
    }

    /**
     * @param  array<string, mixed>  $rate
     * @return 'collection'|'drop_off'
     */
    private function resolveDropoffOrCollection(array $rate, string $serviceName, string $serviceToken): string
    {
        $explicit = strtolower((string) ($rate['dropoff_or_collection'] ?? ''));
        if ($explicit === 'drop_off' || $explicit === 'collection') {
            return $explicit;
        }

        $haystack = strtolower($serviceName.' '.$serviceToken);
        if (str_contains($haystack, 'drop') || str_contains($haystack, 'parcelshop') || str_contains($haystack, 'locker')) {
            return 'drop_off';
        }

        return 'collection';
    }
}
