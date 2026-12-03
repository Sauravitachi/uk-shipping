<?php

declare(strict_types=1);

namespace App\Data;

readonly class QuoteOptionData
{
    public function __construct(
        public string $id,
        public string $carrier,
        public string $carrierName,
        public string $serviceName,
        public string $dropoffType,
        public string $etaLabel,
        public int $etaHours,
        public int $pricePence,
        public ?string $badge = null,
    ) {}

    /**
     * Format integer pence as a GBP currency string without float arithmetic.
     */
    public function formattedPrice(): string
    {
        return sprintf('£%d.%02d', intdiv($this->pricePence, 100), $this->pricePence % 100);
    }

    /**
     * Convert DTO to array for Livewire state and query strings.
     *
     * @return array<string, int|string|null>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'carrier' => $this->carrier,
            'carrier_name' => $this->carrierName,
            'service_name' => $this->serviceName,
            'dropoff_type' => $this->dropoffType,
            'eta_label' => $this->etaLabel,
            'eta_hours' => $this->etaHours,
            'price_pence' => $this->pricePence,
            'formatted_price' => $this->formattedPrice(),
            'badge' => $this->badge,
        ];
    }
}
