<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\AddressLookupDTO;
use App\Exceptions\InvalidPostcodeException;
use App\Support\UKZoneHelper;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class PostcodeService
{
    /**
     * Look up UK addresses for a postcode via Ideal Postcodes with 30-day caching.
     *
     * @return list<AddressLookupDTO>
     *
     * @throws InvalidPostcodeException
     */
    public function lookup(string $postcode): array
    {
        $normalized = UKZoneHelper::normalizePostcode($postcode);

        if (! UKZoneHelper::isValidUkPostcode($normalized)) {
            throw new InvalidPostcodeException("The postcode '{$normalized}' is not a valid UK postcode.");
        }

        $cacheStore = Cache::store((string) config('shipping.cache_store', 'redis'));
        $cacheKey = 'paf:'.$normalized;

        /** @var list<AddressLookupDTO>|null $cached */
        $cached = $cacheStore->get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $baseUrl = rtrim((string) config('services.ideal_postcodes.base_url', 'https://api.ideal-postcodes.co.uk/v1'), '/');
        $apiKey = (string) config('services.ideal_postcodes.key', '');
        $timeoutSeconds = min(3, max(1, (int) config('services.ideal_postcodes.timeout_seconds', 2)));

        try {
            $response = Http::timeout($timeoutSeconds)
                ->acceptJson()
                ->get($baseUrl.'/postcodes/'.rawurlencode($normalized), [
                    'api_key' => $apiKey,
                ]);
        } catch (Throwable $exception) {
            Log::warning('Ideal Postcodes lookup failed due to transport error.', [
                'postcode' => $normalized,
                'error' => $exception->getMessage(),
            ]);

            throw new InvalidPostcodeException("Unable to verify postcode '{$normalized}' at this time.", 0, $exception);
        }

        if ($response->status() === 404) {
            throw new InvalidPostcodeException("No addresses were found for postcode '{$normalized}'.");
        }

        if ($response->failed()) {
            Log::warning('Ideal Postcodes API returned non-success status.', [
                'postcode' => $normalized,
                'status' => $response->status(),
            ]);

            throw new InvalidPostcodeException("Unable to verify postcode '{$normalized}' at this time.");
        }

        $results = $response->json('result');
        if (! is_array($results) || $results === []) {
            throw new InvalidPostcodeException("No addresses were found for postcode '{$normalized}'.");
        }

        $addresses = [];
        foreach ($results as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $line1 = trim((string) ($entry['line_1'] ?? ''));
            if ($line1 === '') {
                continue;
            }

            $line2Raw = trim((string) ($entry['line_2'] ?? ''));
            $countyRaw = trim((string) ($entry['county'] ?? ''));
            $city = trim((string) ($entry['post_town'] ?? $entry['city'] ?? ''));

            $addresses[] = new AddressLookupDTO(
                line1: $line1,
                line2: $line2Raw !== '' ? $line2Raw : null,
                city: $city,
                county: $countyRaw !== '' ? $countyRaw : null,
                postcode: UKZoneHelper::normalizePostcode((string) ($entry['postcode'] ?? $normalized)),
            );
        }

        if ($addresses === []) {
            throw new InvalidPostcodeException("No addresses were found for postcode '{$normalized}'.");
        }

        $ttl = (int) config('shipping.postcode_cache_ttl_seconds', 60 * 60 * 24 * 30);
        $cacheStore->put($cacheKey, $addresses, $ttl);

        return $addresses;
    }
}
