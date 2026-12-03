<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Contracts\CarrierInterface;
use App\DTOs\CarrierQuoteDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetQuotesRequest;
use App\Support\RateCalculator;
use App\Support\UKZoneHelper;
use Illuminate\Http\JsonResponse;

class QuoteController extends Controller
{
    public function __invoke(GetQuotesRequest $request, CarrierInterface $carrier): JsonResponse
    {
        $dto = $request->toDto();
        $rates = $carrier->getRates($dto);

        $cheapest = $rates;
        usort(
            $cheapest,
            static fn (CarrierQuoteDTO $a, CarrierQuoteDTO $b): int => [$a->customerPricePence, $a->estimatedDays] <=> [$b->customerPricePence, $b->estimatedDays]
        );

        $fastest = $rates;
        usort(
            $fastest,
            static fn (CarrierQuoteDTO $a, CarrierQuoteDTO $b): int => [$a->estimatedDays, $a->customerPricePence] <=> [$b->estimatedDays, $b->customerPricePence]
        );

        $billableWeightGrams = RateCalculator::billableWeightGrams(
            $dto->weightGrams,
            $dto->lengthCm,
            $dto->widthCm,
            $dto->heightCm,
        );

        return response()->json([
            'from_postcode' => $dto->fromPostcode,
            'to_postcode' => $dto->toPostcode,
            'billable_weight_grams' => $billableWeightGrams,
            'is_remote_zone' => UKZoneHelper::isRemoteZone($dto->fromPostcode) || UKZoneHelper::isRemoteZone($dto->toPostcode),
            'requires_customs' => UKZoneHelper::requiresCustoms($dto->toPostcode),
            'quotes' => [
                'cheapest' => array_map(static fn (CarrierQuoteDTO $quote): array => $quote->toArray(), $cheapest),
                'fastest' => array_map(static fn (CarrierQuoteDTO $quote): array => $quote->toArray(), $fastest),
            ],
        ]);
    }
}
