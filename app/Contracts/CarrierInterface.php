<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\CarrierQuoteDTO;
use App\DTOs\QuoteRequestDTO;
use App\Models\Shipment;

interface CarrierInterface
{
    /**
     * Fetch normalized carrier rate quotes for a parcel specification.
     *
     * @return list<CarrierQuoteDTO>
     */
    public function getRates(QuoteRequestDTO $request): array;

    /**
     * Purchase a carrier shipping label for a paid shipment (Phase 3).
     *
     * @return array<string, mixed>
     */
    public function purchaseLabel(Shipment $shipment, string $rateId): array;

    /**
     * Parse and verify an incoming carrier tracking webhook payload (Phase 3).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function parseWebhook(array $payload, ?string $signature = null): array;
}
