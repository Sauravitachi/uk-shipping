<?php

declare(strict_types=1);

namespace App\Support;

class UKZoneHelper
{
    private const UK_POSTCODE_REGEX = '/^(GIR\s0AA|[A-PR-UWYZ][A-HK-Y]?\d[A-Z\d]?\s\d[ABD-HJLNP-UW-Z]{2})$/';

    /**
     * Normalize a UK postcode to uppercase with a single space before the 3-character inward code.
     */
    public static function normalizePostcode(string $postcode): string
    {
        $compact = strtoupper((string) preg_replace('/\s+/', '', trim($postcode)));

        if (strlen($compact) <= 3) {
            return $compact;
        }

        return substr($compact, 0, -3).' '.substr($compact, -3);
    }

    /**
     * Validate standard UK Royal Mail / Channel Islands / Isle of Man postcode formatting.
     */
    public static function isValidUkPostcode(string $postcode): bool
    {
        $normalized = self::normalizePostcode($postcode);

        return preg_match(self::UK_POSTCODE_REGEX, $normalized) === 1;
    }

    /**
     * Determine whether the postcode falls in a UK remote / Highlands & Islands surcharge zone.
     */
    public static function isRemoteZone(string $postcode): bool
    {
        $normalized = self::normalizePostcode($postcode);
        $outward = explode(' ', $normalized)[0];

        if (preg_match('/^(IV|HS|KW|ZE|IM|GY|JE)\d/', $outward) === 1) {
            return true;
        }

        if (preg_match('/^PA(\d+)/', $outward, $matches) === 1) {
            $district = (int) $matches[1];

            return $district >= 20 && $district <= 78;
        }

        if (preg_match('/^PH(\d+)/', $outward, $matches) === 1) {
            $district = (int) $matches[1];

            return $district >= 17 && $district <= 44;
        }

        return false;
    }

    /**
     * Determine whether shipments to this postcode require customs / commercial invoice declarations.
     */
    public static function requiresCustoms(string $postcode): bool
    {
        $normalized = self::normalizePostcode($postcode);

        return preg_match('/^BT\d/', $normalized) === 1;
    }
}
