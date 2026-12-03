<?php

declare(strict_types=1);

namespace App\DTOs;

readonly class AddressLookupDTO
{
    public function __construct(
        public string $line1,
        public ?string $line2,
        public string $city,
        public ?string $county,
        public string $postcode,
    ) {}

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
        ];
    }
}
