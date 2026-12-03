<?php

declare(strict_types=1);

namespace App\DTOs;

readonly class QuoteRequestDTO
{
    public function __construct(
        public string $fromPostcode,
        public string $toPostcode,
        public int $weightGrams,
        public int $lengthCm,
        public int $widthCm,
        public int $heightCm,
    ) {}
}
