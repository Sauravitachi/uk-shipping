<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\UKZoneHelper;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $fromAddress = $this->input('from_address');
        $toAddress = $this->input('to_address');

        if (is_array($fromAddress) && is_string($fromAddress['postcode'] ?? null)) {
            $fromAddress['postcode'] = UKZoneHelper::normalizePostcode($fromAddress['postcode']);
            $this->merge(['from_address' => $fromAddress]);
        }

        if (is_array($toAddress) && is_string($toAddress['postcode'] ?? null)) {
            $toAddress['postcode'] = UKZoneHelper::normalizePostcode($toAddress['postcode']);
            $this->merge(['to_address' => $toAddress]);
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

        $toPostcode = (string) ($this->input('to_address.postcode') ?? '');
        $requiresCustoms = $toPostcode !== '' && UKZoneHelper::requiresCustoms($toPostcode);

        return [
            'from_address' => ['required', 'array'],
            'from_address.full_name' => ['required', 'string', 'max:255'],
            'from_address.phone' => ['required', 'string', 'max:30'],
            'from_address.line_1' => ['required', 'string', 'max:255'],
            'from_address.line_2' => ['nullable', 'string', 'max:255'],
            'from_address.city' => ['required', 'string', 'max:120'],
            'from_address.county' => ['nullable', 'string', 'max:120'],
            'from_address.postcode' => ['required', 'string', $postcodeRule],
            'from_address.country_code' => ['nullable', 'string', 'size:2'],

            'to_address' => ['required', 'array'],
            'to_address.full_name' => ['required', 'string', 'max:255'],
            'to_address.phone' => ['required', 'string', 'max:30'],
            'to_address.line_1' => ['required', 'string', 'max:255'],
            'to_address.line_2' => ['nullable', 'string', 'max:255'],
            'to_address.city' => ['required', 'string', 'max:120'],
            'to_address.county' => ['nullable', 'string', 'max:120'],
            'to_address.postcode' => ['required', 'string', $postcodeRule],
            'to_address.country_code' => ['nullable', 'string', 'size:2'],

            'rate_id' => ['required', 'string', 'max:255'],
            'carrier' => ['required', 'string', 'max:100'],
            'service_name' => ['required', 'string', 'max:255'],

            'weight_grams' => ['required', 'integer', 'min:100', 'max:30000'],
            'length_cm' => ['required', 'integer', 'min:1', 'max:150'],
            'width_cm' => ['required', 'integer', 'min:1', 'max:150'],
            'height_cm' => ['required', 'integer', 'min:1', 'max:150'],

            'idempotency_key' => ['nullable', 'uuid'],

            'customs_description' => $requiresCustoms ? ['required', 'string', 'max:255'] : ['nullable', 'string', 'max:255'],
            'customs_value_pence' => $requiresCustoms ? ['required', 'integer', 'min:1'] : ['nullable', 'integer', 'min:1'],
        ];
    }
}
