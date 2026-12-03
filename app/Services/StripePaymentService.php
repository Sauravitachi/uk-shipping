<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Shipment;
use Stripe\StripeClient;

class StripePaymentService
{
    public function __construct(
        private ?StripeClient $client = null,
    ) {}

    /**
     * Create a GBP PaymentIntent locked to the server-side shipment price in integer pence.
     *
     * @return array{id: string, client_secret: string}
     */
    public function createPaymentIntent(Shipment $shipment): array
    {
        $client = $this->client ?? new StripeClient((string) config('services.stripe.secret'));

        $intent = $client->paymentIntents->create([
            'amount' => (int) $shipment->quoted_price_pence,
            'currency' => 'gbp',
            'automatic_payment_methods' => ['enabled' => true],
            'metadata' => [
                'shipment_id' => (string) $shipment->id,
                'order_ref' => $shipment->order_ref,
            ],
        ], [
            'idempotency_key' => 'pi_'.$shipment->idempotency_key,
        ]);

        return [
            'id' => (string) $intent->id,
            'client_secret' => (string) $intent->client_secret,
        ];
    }
}
