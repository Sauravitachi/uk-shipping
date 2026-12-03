<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\CarrierInterface;
use App\DTOs\CarrierQuoteDTO;
use App\DTOs\QuoteRequestDTO;
use App\Enums\ShipmentStatus;
use App\Http\Requests\StoreCheckoutRequest;
use App\Models\Address;
use App\Models\Shipment;
use App\Services\StripePaymentService;
use App\Support\UKZoneHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function store(
        StoreCheckoutRequest $request,
        CarrierInterface $carrier,
        StripePaymentService $stripe,
    ): JsonResponse {
        $validated = $request->validated();
        $user = $request->user();

        $fromPostcode = UKZoneHelper::normalizePostcode((string) $validated['from_address']['postcode']);
        $toPostcode = UKZoneHelper::normalizePostcode((string) $validated['to_address']['postcode']);

        // Never trust client prices: always resolve the authoritative quote server-side.
        $rates = $carrier->getRates(new QuoteRequestDTO(
            fromPostcode: $fromPostcode,
            toPostcode: $toPostcode,
            weightGrams: (int) $validated['weight_grams'],
            lengthCm: (int) $validated['length_cm'],
            widthCm: (int) $validated['width_cm'],
            heightCm: (int) $validated['height_cm'],
        ));

        $matchedQuote = null;
        foreach ($rates as $quote) {
            if ($quote instanceof CarrierQuoteDTO && $quote->rateId === $validated['rate_id']) {
                $matchedQuote = $quote;
                break;
            }
        }

        if ($matchedQuote === null) {
            return response()->json([
                'message' => 'The selected shipping rate could not be verified. Please refresh your quotes.',
            ], 422);
        }

        $idempotencyKey = (string) ($validated['idempotency_key'] ?? Str::uuid());

        $shipment = DB::transaction(function () use ($validated, $user, $matchedQuote, $fromPostcode, $toPostcode, $idempotencyKey): Shipment {
            $fromAddress = Address::create([
                'user_id' => $user->id,
                'full_name' => $validated['from_address']['full_name'],
                'phone' => $validated['from_address']['phone'],
                'line_1' => $validated['from_address']['line_1'],
                'line_2' => $validated['from_address']['line_2'] ?? null,
                'city' => $validated['from_address']['city'],
                'county' => $validated['from_address']['county'] ?? null,
                'postcode' => $fromPostcode,
                'country_code' => strtoupper((string) ($validated['from_address']['country_code'] ?? 'GB')),
            ]);

            $toAddress = Address::create([
                'user_id' => $user->id,
                'full_name' => $validated['to_address']['full_name'],
                'phone' => $validated['to_address']['phone'],
                'line_1' => $validated['to_address']['line_1'],
                'line_2' => $validated['to_address']['line_2'] ?? null,
                'city' => $validated['to_address']['city'],
                'county' => $validated['to_address']['county'] ?? null,
                'postcode' => $toPostcode,
                'country_code' => strtoupper((string) ($validated['to_address']['country_code'] ?? 'GB')),
            ]);

            return Shipment::create([
                'user_id' => $user->id,
                'order_ref' => (string) Str::uuid(),
                'idempotency_key' => $idempotencyKey,
                'from_address_id' => $fromAddress->id,
                'to_address_id' => $toAddress->id,
                'carrier' => $matchedQuote->carrier,
                'service_name' => $matchedQuote->serviceName,
                'rate_id' => $matchedQuote->rateId,
                'weight_grams' => (int) $validated['weight_grams'],
                'length_cm' => (int) $validated['length_cm'],
                'width_cm' => (int) $validated['width_cm'],
                'height_cm' => (int) $validated['height_cm'],
                'quoted_price_pence' => $matchedQuote->customerPricePence,
                'customs_description' => $validated['customs_description'] ?? null,
                'customs_value_pence' => isset($validated['customs_value_pence']) ? (int) $validated['customs_value_pence'] : null,
                'status' => ShipmentStatus::Draft,
            ]);
        });

        $paymentIntent = $stripe->createPaymentIntent($shipment);

        $shipment->update([
            'stripe_payment_intent_id' => $paymentIntent['id'],
        ]);

        return response()->json([
            'order_ref' => $shipment->order_ref,
            'client_secret' => $paymentIntent['client_secret'],
            'amount_pence' => $shipment->quoted_price_pence,
            'currency' => 'gbp',
        ], 201);
    }
}
