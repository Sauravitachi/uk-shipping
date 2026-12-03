<?php

declare(strict_types=1);

namespace App\DTOs;

readonly class CarrierQuoteDTO
{
    /**
     * @param  'collection'|'drop_off'  $dropoffOrCollection
     */
    public function __construct(
        public string $carrier,
        public string $serviceName,
        public string $rateId,
        public string $dropoffOrCollection,
        public int $estimatedDays,
        public int $carrierCostPence,
        public int $customerPricePence,
    ) {}

    /**
     * Format customer price in GBP without floating-point arithmetic.
     */
    public function formattedCustomerPrice(): string
    {
        return sprintf('£%d.%02d', intdiv($this->customerPricePence, 100), $this->customerPricePence % 100);
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'carrier' => $this->carrier,
            'service_name' => $this->serviceName,
            'rate_id' => $this->rateId,
            'dropoff_or_collection' => $this->dropoffOrCollection,
            'estimated_days' => $this->estimatedDays,
            'carrier_cost_pence' => $this->carrierCostPence,
            'customer_price_pence' => $this->customerPricePence,
            'customer_price_formatted' => $this->formattedCustomerPrice(),
        ];
    }
}
