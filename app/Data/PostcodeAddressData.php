<?php

declare(strict_types=1);

namespace App\Data;

readonly class PostcodeAddressData
{
    public function __construct(
        public string $line1,
        public ?string $line2,
        public string $city,
        public ?string $county,
        public string $postcode,
        public string $countryCode = 'GB',
    ) {}

    /**
     * Format as a single-line summary for dropdown selection.
     */
    public function label(): string
    {
        $parts = array_filter([
            $this->line1,
            $this->line2,
            $this->city,
            $this->postcode,
        ]);

        return implode(', ', $parts);
    }

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return [
            'line_1' => $this->line1,
            'line_2' => $this->line2,
            'city' => $this->city,
            'county' => $this->county,
            'postcode' => $this->postcode,
            'country_code' => $this->countryCode,
            'label' => $this->label(),
        ];
    }
}
