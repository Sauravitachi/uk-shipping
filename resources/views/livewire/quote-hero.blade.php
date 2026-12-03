<?php

declare(strict_types=1);

use App\Services\UkPostcodeLookupService;
use Livewire\Volt\Component;

new class extends Component
{
    public string $fromPostcode = 'CV34 6UW';

    public string $toPostcode = 'M1 1AE';

    public string $weightKg = '2';

    public int $lengthCm = 32;

    public int $widthCm = 22;

    public int $heightCm = 14;

    public string $selectedPreset = 'shoebox';

    public function applyPreset(string $preset): void
    {
        $this->selectedPreset = $preset;

        match ($preset) {
            'small_packet' => [$this->weightKg, $this->lengthCm, $this->widthCm, $this->heightCm] = ['1', 25, 18, 10],
            'shoebox' => [$this->weightKg, $this->lengthCm, $this->widthCm, $this->heightCm] = ['2', 32, 22, 14],
            'medium_box' => [$this->weightKg, $this->lengthCm, $this->widthCm, $this->heightCm] = ['5', 45, 35, 25],
            default => null,
        };
    }

    public function compareRates(UkPostcodeLookupService $postcodes): void
    {
        $this->fromPostcode = $postcodes->normalize($this->fromPostcode);
        $this->toPostcode = $postcodes->normalize($this->toPostcode);

        $this->validate([
            'fromPostcode' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail) use ($postcodes): void {
                    if (! $postcodes->isValid((string) $value)) {
                        $fail('Enter a valid UK origin postcode (e.g. CV34 6UW).');
                    }
                },
            ],
            'toPostcode' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail) use ($postcodes): void {
                    if (! $postcodes->isValid((string) $value)) {
                        $fail('Enter a valid UK destination postcode (e.g. M1 1AE).');
                    }
                },
            ],
            'weightKg' => ['required', 'numeric', 'min:0.1', 'max:30'],
        ]);

        $weightGrams = max(100, (int) round((float) $this->weightKg * 1000));

        $this->redirect(
            route('quotes', [
                'from' => $this->fromPostcode,
                'to' => $this->toPostcode,
                'weight' => $weightGrams,
                'length' => $this->lengthCm,
                'width' => $this->widthCm,
                'height' => $this->heightCm,
            ]),
            navigate: true
        );
    }
}; ?>

<div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-7 shadow-sm">
    <div class="mb-5">
        <h2 class="font-display text-lg font-bold text-[#0F2942]">Instant Freight &amp; Courier Quote</h2>
        <p class="mt-0.5 text-sm text-[#475569]">Compare Freightline dedicated vans, express road, and air options.</p>
    </div>

    <form wire:submit="compareRates" class="space-y-5">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="hero-from" :value="__('Collection Postcode')" />
                <x-text-input
                    wire:model="fromPostcode"
                    id="hero-from"
                    type="text"
                    placeholder="CV34 6UW"
                    class="mt-1.5 font-mono uppercase tabular-nums"
                    required
                />
                <x-input-error :messages="$errors->get('fromPostcode')" class="mt-1.5" />
            </div>

            <div>
                <x-input-label for="hero-to" :value="__('Delivery Postcode')" />
                <x-text-input
                    wire:model="toPostcode"
                    id="hero-to"
                    type="text"
                    placeholder="M1 1AE"
                    class="mt-1.5 font-mono uppercase tabular-nums"
                    required
                />
                <x-input-error :messages="$errors->get('toPostcode')" class="mt-1.5" />
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="hero-weight" :value="__('Consignment Weight (kg)')" />
                <span class="text-xs font-mono tabular-nums text-[#475569]">
                    {{ $lengthCm }} × {{ $widthCm }} × {{ $heightCm }} cm
                </span>
            </div>

            <x-text-input
                wire:model="weightKg"
                id="hero-weight"
                type="number"
                step="0.1"
                min="0.1"
                max="30"
                class="mt-1.5 font-mono tabular-nums"
                required
            />
            <x-input-error :messages="$errors->get('weightKg')" class="mt-1.5" />

            <!-- Quick-tap preset pills -->
            <div class="mt-3 flex flex-wrap gap-2">
                <button
                    type="button"
                    wire:click="applyPreset('small_packet')"
                    class="rounded-full px-3 py-1.5 text-xs font-medium transition {{ $selectedPreset === 'small_packet' ? 'bg-[#0F2942] text-white' : 'bg-[#FAF9F6] text-[#475569] border border-gray-200 hover:border-gray-300' }}"
                >
                    Urgent Packet 1kg
                </button>
                <button
                    type="button"
                    wire:click="applyPreset('shoebox')"
                    class="rounded-full px-3 py-1.5 text-xs font-medium transition {{ $selectedPreset === 'shoebox' ? 'bg-[#0F2942] text-white' : 'bg-[#FAF9F6] text-[#475569] border border-gray-200 hover:border-gray-300' }}"
                >
                    Small Crate 2kg
                </button>
                <button
                    type="button"
                    wire:click="applyPreset('medium_box')"
                    class="rounded-full px-3 py-1.5 text-xs font-medium transition {{ $selectedPreset === 'medium_box' ? 'bg-[#0F2942] text-white' : 'bg-[#FAF9F6] text-[#475569] border border-gray-200 hover:border-gray-300' }}"
                >
                    Industrial Box 5kg
                </button>
            </div>
        </div>

        <x-primary-button class="w-full py-3 text-base sm:text-sm">
            <span wire:loading.remove wire:target="compareRates">Compare Live Rates →</span>
            <span wire:loading wire:target="compareRates">Checking Freightline dispatch rates…</span>
        </x-primary-button>
    </form>
</div>
