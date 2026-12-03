<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\CarrierQuoteDTO;
use App\DTOs\QuoteRequestDTO;
use App\Enums\ShipmentStatus;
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
     * Purchase a carrier shipping label for a paid shipment.
     *
     * @return array{tracking_number: string, label_url: string, transaction_id: string}
     */
    public function purchaseLabel(Shipment $shipment, ?string $rateId = null): array;

    /**
     * Parse and normalize an incoming carrier tracking webhook payload.
     *
     * @param  array<string, mixed>  $payload
     * @return array{
     *     event_id: string,
     *     tracking_number: string,
     *     status: ShipmentStatus,
     *     location: ?string,
     *     occurred_at: string
     * }
     */
    public function parseWebhook(array $payload, ?string $signature = null): array;
}
