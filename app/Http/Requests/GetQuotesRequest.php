<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\QuoteRequestDTO;
use App\Support\UKZoneHelper;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class GetQuotesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if (is_string($this->input('from_postcode'))) {
            $merge['from_postcode'] = UKZoneHelper::normalizePostcode($this->input('from_postcode'));
        }

        if (is_string($this->input('to_postcode'))) {
            $merge['to_postcode'] = UKZoneHelper::normalizePostcode($this->input('to_postcode'));
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $postcodeRule = static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || ! UKZoneHelper::isValidUkPostcode($value)) {
                $fail("The {$attribute} field must be a valid UK postcode.");
            }
        };

        return [
            'from_postcode' => ['required', 'string', $postcodeRule],
            'to_postcode' => ['required', 'string', $postcodeRule],
            'weight_grams' => ['required', 'integer', 'min:100', 'max:30000'],
            'length_cm' => ['required', 'integer', 'min:1', 'max:150'],
            'width_cm' => ['required', 'integer', 'min:1', 'max:150'],
            'height_cm' => ['required', 'integer', 'min:1', 'max:150'],
        ];
    }

    public function toDto(): QuoteRequestDTO
    {
        $validated = $this->validated();

        return new QuoteRequestDTO(
            fromPostcode: UKZoneHelper::normalizePostcode((string) $validated['from_postcode']),
            toPostcode: UKZoneHelper::normalizePostcode((string) $validated['to_postcode']),
            weightGrams: (int) $validated['weight_grams'],
            lengthCm: (int) $validated['length_cm'],
            widthCm: (int) $validated['width_cm'],
            heightCm: (int) $validated['height_cm'],
        );
    }
}
