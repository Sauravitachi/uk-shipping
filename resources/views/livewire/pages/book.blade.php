<?php

declare(strict_types=1);

use App\Enums\ShipmentStatus;
use App\Models\Address;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Services\CarrierQuoteService;
use App\Services\UkPostcodeLookupService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;

new #[Layout('layouts.public')] class extends Component
{
    #[Url]
    public string $from = 'CV34 6UW';

    #[Url]
    public string $to = 'M1 1AE';

    #[Url]
    public int $weight = 2000;

    #[Url]
    public int $length = 32;

    #[Url]
    public int $width = 22;

    #[Url]
    public int $height = 14;

    #[Url]
    public string $service = 'freightline_next_day_road';

    public int $step = 1;

    public string $idempotencyKey = '';

    // Sender address
    public string $fromFullName = '';

    public string $fromPhone = '';

    public string $fromLine1 = '';

    public string $fromLine2 = '';

    public string $fromCity = '';

    public string $fromCounty = '';

    public string $fromPostcode = '';

    public string $fromCountryCode = 'GB';

    /** @var list<array<string, string|null>> */
    public array $fromSuggestions = [];

    public ?string $fromLookupError = null;

    // Recipient address
    public string $toFullName = '';

    public string $toPhone = '';

    public string $toLine1 = '';

    public string $toLine2 = '';

    public string $toCity = '';

    public string $toCounty = '';

    public string $toPostcode = '';

    public string $toCountryCode = 'GB';

    /** @var list<array<string, string|null>> */
    public array $toSuggestions = [];

    public ?string $toLookupError = null;

    // Conditional NI / international customs
    public string $customsDescription = '';

    public string $customsValueGbp = '';

    // Step 2: Parcel & cover
    public string $parcelContents = 'Retail goods';

    public bool $acceptedProhibitedItems = false;

    public bool $includeExtendedCover = false;

    // Step 3: Payment element UI state
    public string $cardholderName = '';

    public function mount(UkPostcodeLookupService $postcodes): void
    {
        $this->idempotencyKey = (string) Str::uuid();
        $this->fromPostcode = $postcodes->normalize($this->from);
        $this->toPostcode = $postcodes->normalize($this->to);
        $this->weight = max(100, min(30000, $this->weight));

        $user = Auth::user();
        if ($user) {
            $this->fromFullName = $user->name;
            $this->cardholderName = $user->name;
        }
    }

    public function lookupAddress(string $side, UkPostcodeLookupService $postcodes): void
    {
        if ($side === 'from') {
            $this->fromPostcode = $postcodes->normalize($this->fromPostcode);
            $results = $postcodes->lookup($this->fromPostcode);
            $this->fromSuggestions = array_map(fn ($item): array => $item->toArray(), $results);
            $this->fromLookupError = count($results) === 0
                ? 'Postcode not found. Please enter a valid UK postcode (e.g. SW1A 1AA).'
                : null;

            return;
        }

        $this->toPostcode = $postcodes->normalize($this->toPostcode);
        $results = $postcodes->lookup($this->toPostcode);
        $this->toSuggestions = array_map(fn ($item): array => $item->toArray(), $results);
        $this->toLookupError = count($results) === 0
            ? 'Postcode not found. Please enter a valid UK postcode (e.g. M1 1AE).'
            : null;
    }

    public function selectSuggestion(string $side, string $index): void
    {
        if ($index === '') {
            return;
        }

        $idx = (int) $index;

        if ($side === 'from' && isset($this->fromSuggestions[$idx])) {
            $picked = $this->fromSuggestions[$idx];
            $this->fromLine1 = (string) ($picked['line_1'] ?? '');
            $this->fromLine2 = (string) ($picked['line_2'] ?? '');
            $this->fromCity = (string) ($picked['city'] ?? '');
            $this->fromCounty = (string) ($picked['county'] ?? '');
            $this->fromPostcode = (string) ($picked['postcode'] ?? '');

            return;
        }

        if ($side === 'to' && isset($this->toSuggestions[$idx])) {
            $picked = $this->toSuggestions[$idx];
            $this->toLine1 = (string) ($picked['line_1'] ?? '');
            $this->toLine2 = (string) ($picked['line_2'] ?? '');
            $this->toCity = (string) ($picked['city'] ?? '');
            $this->toCounty = (string) ($picked['county'] ?? '');
            $this->toPostcode = (string) ($picked['postcode'] ?? '');
        }
    }

    public function goToStep(int $target): void
    {
        if ($target < $this->step && $target >= 1) {
            $this->step = $target;
        }
    }

    public function nextStep(UkPostcodeLookupService $postcodes): void
    {
        if ($this->step === 1) {
            $this->fromPostcode = $postcodes->normalize($this->fromPostcode);
            $this->toPostcode = $postcodes->normalize($this->toPostcode);

            $rules = [
                'fromFullName' => ['required', 'string', 'max:255'],
                'fromPhone' => ['required', 'string', 'max:30'],
                'fromLine1' => ['required', 'string', 'max:255'],
                'fromCity' => ['required', 'string', 'max:120'],
                'fromPostcode' => ['required', 'string', 'max:16'],
                'toFullName' => ['required', 'string', 'max:255'],
                'toPhone' => ['required', 'string', 'max:30'],
                'toLine1' => ['required', 'string', 'max:255'],
                'toCity' => ['required', 'string', 'max:120'],
                'toPostcode' => ['required', 'string', 'max:16'],
            ];

            if ($postcodes->requiresCustomsDeclaration($this->toPostcode, $this->toCountryCode)) {
                $rules['customsDescription'] = ['required', 'string', 'max:255'];
                $rules['customsValueGbp'] = ['required', 'numeric', 'min:1', 'max:50000'];
            }

            $this->validate($rules);
            $this->step = 2;

            return;
        }

        if ($this->step === 2) {
            $this->validate([
                'parcelContents' => ['required', 'string', 'max:255'],
                'acceptedProhibitedItems' => ['accepted'],
            ], [
                'acceptedProhibitedItems.accepted' => 'Please confirm the parcel does not contain prohibited items.',
            ]);

            $this->step = 3;
        }
    }

    public function completeBooking(CarrierQuoteService $quotes, UkPostcodeLookupService $postcodes): void
    {
        $this->validate([
            'cardholderName' => ['required', 'string', 'max:255'],
        ]);

        $user = Auth::user();
        if (! $user) {
            $this->redirect(route('login'), navigate: true);

            return;
        }

        $quote = $quotes->findQuote(
            $this->service,
            $postcodes->isValid($this->fromPostcode) ? $this->fromPostcode : $this->from,
            $postcodes->isValid($this->toPostcode) ? $this->toPostcode : $this->to,
            $this->weight,
            $this->length,
            $this->width,
            $this->height,
        );

        $basePence = $quote?->pricePence ?? 2495;
        $coverPence = $this->includeExtendedCover ? 150 : 0;
        $totalPence = $basePence + $coverPence;
        $carrier = $quote?->carrier ?? 'freightline';
        $serviceName = $quote?->serviceName ?? 'Freightline UK Express Road';

        $existing = Shipment::where('idempotency_key', $this->idempotencyKey)->first();
        if ($existing) {
            $this->redirect(route('track.show', $existing), navigate: true);

            return;
        }

        $shipment = DB::transaction(function () use ($user, $totalPence, $carrier, $serviceName): Shipment {
            $fromAddress = Address::create([
                'user_id' => $user->id,
                'full_name' => $this->fromFullName,
                'phone' => $this->fromPhone,
                'line_1' => $this->fromLine1,
                'line_2' => $this->fromLine2 !== '' ? $this->fromLine2 : null,
                'city' => $this->fromCity,
                'county' => $this->fromCounty !== '' ? $this->fromCounty : null,
                'postcode' => $this->fromPostcode,
                'country_code' => $this->fromCountryCode,
            ]);

            $toAddress = Address::create([
                'user_id' => $user->id,
                'full_name' => $this->toFullName,
                'phone' => $this->toPhone,
                'line_1' => $this->toLine1,
                'line_2' => $this->toLine2 !== '' ? $this->toLine2 : null,
                'city' => $this->toCity,
                'county' => $this->toCounty !== '' ? $this->toCounty : null,
                'postcode' => $this->toPostcode,
                'country_code' => $this->toCountryCode,
            ]);

            $orderRef = (string) Str::uuid();
            $trackingPrefix = strtoupper(substr($carrier, 0, 2));
            $trackingNumber = $trackingPrefix.random_int(100000000, 999999999).'GB';

            $shipment = Shipment::create([
                'user_id' => $user->id,
                'order_ref' => $orderRef,
                'idempotency_key' => $this->idempotencyKey,
                'from_address_id' => $fromAddress->id,
                'to_address_id' => $toAddress->id,
                'carrier' => $carrier,
                'service_name' => $serviceName,
                'weight_grams' => $this->weight,
                'length_cm' => $this->length,
                'width_cm' => $this->width,
                'height_cm' => $this->height,
                'quoted_price_pence' => $totalPence,
                'tracking_number' => $trackingNumber,
                'label_s3_path' => 'labels/'.$orderRef.'.pdf',
                'status' => ShipmentStatus::LabelGenerated,
            ]);

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => ShipmentStatus::Paid->value,
                'location' => $this->fromCity.' Dispatch Portal',
                'raw_payload' => ['source' => 'checkout', 'service' => $serviceName],
                'occurred_at' => now()->subMinute(),
            ]);

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => ShipmentStatus::LabelGenerated->value,
                'location' => $this->fromCity.' ('.$this->fromPostcode.')',
                'raw_payload' => ['tracking_number' => $trackingNumber, 'carrier' => $carrier],
                'occurred_at' => now(),
            ]);

            return $shipment;
        });

        $this->redirect(route('track.show', $shipment), navigate: true);
    }

    public function with(CarrierQuoteService $quotes, UkPostcodeLookupService $postcodes): array
    {
        $safeFrom = $postcodes->isValid($this->fromPostcode) ? $this->fromPostcode : $this->from;
        $safeTo = $postcodes->isValid($this->toPostcode) ? $this->toPostcode : $this->to;

        $selectedQuote = null;
        if ($postcodes->isValid($safeFrom) && $postcodes->isValid($safeTo)) {
            $selectedQuote = $quotes->findQuote(
                $this->service,
                $safeFrom,
                $safeTo,
                $this->weight,
                $this->length,
                $this->width,
                $this->height,
            );
        }

        $basePence = $selectedQuote?->pricePence ?? 2495;
        $coverPence = $this->includeExtendedCover ? 150 : 0;
        $totalPence = $basePence + $coverPence;

        return [
            'selectedQuote' => $selectedQuote,
            'basePence' => $basePence,
            'coverPence' => $coverPence,
            'totalPence' => $totalPence,
            'totalFormatted' => CarrierQuoteService::formatPence($totalPence),
            'requiresCustoms' => $postcodes->requiresCustomsDeclaration($this->toPostcode, $this->toCountryCode),
        ];
    }
}; ?>

<div class="py-8 pb-28 lg:pb-12">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 space-y-8">
        <!-- Progress Stepper -->
        <nav aria-label="Booking progress" class="rounded-xl border border-gray-200 bg-white p-4 sm:px-6 shadow-sm">
            <ol class="grid grid-cols-3 gap-2 sm:gap-4 text-sm">
                @foreach ([1 => '1. Addresses', 2 => '2. Parcel & Customs', 3 => '3. Pay & Print'] as $num => $label)
                    <li>
                        <button
                            type="button"
                            wire:click="goToStep({{ $num }})"
                            @disabled($num > $step)
                            class="w-full flex items-center gap-2.5 rounded-lg px-3 py-2 text-left transition {{ $step === $num ? 'bg-[#0F2942] text-white font-semibold' : ($num < $step ? 'bg-[#CCFBF1] text-[#0D9488] font-medium hover:opacity-90' : 'bg-[#FAF9F6] text-[#475569]') }}"
                        >
                            <span class="truncate">{{ $label }}</span>
                        </button>
                    </li>
                @endforeach
            </ol>
        </nav>

        <div class="grid gap-8 lg:grid-cols-12 items-start">
            <!-- Left Main Step Form -->
            <div class="lg:col-span-8 space-y-6">
                @if ($step === 1)
                    <!-- Step 1: Sender & Recipient -->
                    <div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-sm space-y-8">
                        <div>
                            <h1 class="font-display text-2xl font-bold text-[#0F2942]">Sender &amp; Recipient Addresses</h1>
                            <p class="mt-1 text-sm text-[#475569]">Enter a UK postcode and tap Find Address to autofill street details.</p>
                        </div>

                        <!-- Sender -->
                        <div class="space-y-4">
                            <h2 class="font-display text-base font-bold text-[#0F2942] border-b border-gray-100 pb-2">Sender Details</h2>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <x-input-label for="from-name" :value="__('Full Name')" />
                                    <x-text-input wire:model="fromFullName" id="from-name" type="text" class="mt-1" placeholder="Alex Taylor" />
                                    <x-input-error :messages="$errors->get('fromFullName')" class="mt-1" />
                                </div>
                                <div>
                                    <x-input-label for="from-phone" :value="__('UK Phone')" />
                                    <x-text-input wire:model="fromPhone" id="from-phone" type="text" class="mt-1 font-mono tabular-nums" placeholder="07700 900123" />
                                    <x-input-error :messages="$errors->get('fromPhone')" class="mt-1" />
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-3 items-end">
                                <div class="sm:col-span-2">
                                    <x-input-label for="from-postcode" :value="__('Sender Postcode')" />
                                    <x-text-input wire:model="fromPostcode" id="from-postcode" type="text" class="mt-1 font-mono uppercase tabular-nums" placeholder="SW1A 1AA" />
                                    <x-input-error :messages="$errors->get('fromPostcode')" class="mt-1" />
                                </div>
                                <x-secondary-button wire:click="lookupAddress('from')" class="w-full">
                                    <span wire:loading.remove wire:target="lookupAddress('from')">Find Address</span>
                                    <span wire:loading wire:target="lookupAddress('from')">Looking up…</span>
                                </x-secondary-button>
                            </div>

                            @if ($fromLookupError)
                                <p class="text-sm text-rose-600">{{ $fromLookupError }}</p>
                            @endif

                            @if (count($fromSuggestions) > 0)
                                <div>
                                    <label class="block text-xs font-medium text-[#475569]">Select matching address</label>
                                    <select wire:change="selectSuggestion('from', $event.target.value)" class="mt-1 w-full rounded-lg border-gray-200 bg-[#FAF9F6] px-3 py-2.5 text-base sm:text-sm text-[#0F2942]">
                                        <option value="">Choose an address…</option>
                                        @foreach ($fromSuggestions as $idx => $suggestion)
                                            <option value="{{ $idx }}">{{ $suggestion['label'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <x-input-label for="from-line1" :value="__('Address Line 1')" />
                                    <x-text-input wire:model="fromLine1" id="from-line1" type="text" class="mt-1" placeholder="10 Downing Street" />
                                    <x-input-error :messages="$errors->get('fromLine1')" class="mt-1" />
                                </div>
                                <div>
                                    <x-input-label for="from-city" :value="__('Town / City')" />
                                    <x-text-input wire:model="fromCity" id="from-city" type="text" class="mt-1" placeholder="London" />
                                    <x-input-error :messages="$errors->get('fromCity')" class="mt-1" />
                                </div>
                            </div>
                        </div>

                        <!-- Recipient -->
                        <div class="space-y-4 pt-4 border-t border-gray-200">
                            <h2 class="font-display text-base font-bold text-[#0F2942] border-b border-gray-100 pb-2">Recipient Details</h2>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <x-input-label for="to-name" :value="__('Full Name')" />
                                    <x-text-input wire:model="toFullName" id="to-name" type="text" class="mt-1" placeholder="Samira Khan" />
                                    <x-input-error :messages="$errors->get('toFullName')" class="mt-1" />
                                </div>
                                <div>
                                    <x-input-label for="to-phone" :value="__('UK Phone')" />
                                    <x-text-input wire:model="toPhone" id="to-phone" type="text" class="mt-1 font-mono tabular-nums" placeholder="07700 900456" />
                                    <x-input-error :messages="$errors->get('toPhone')" class="mt-1" />
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-3 items-end">
                                <div class="sm:col-span-2">
                                    <x-input-label for="to-postcode" :value="__('Recipient Postcode')" />
                                    <x-text-input wire:model.live.debounce.400ms="toPostcode" id="to-postcode" type="text" class="mt-1 font-mono uppercase tabular-nums" placeholder="M1 1AE" />
                                    <x-input-error :messages="$errors->get('toPostcode')" class="mt-1" />
                                </div>
                                <x-secondary-button wire:click="lookupAddress('to')" class="w-full">
                                    <span wire:loading.remove wire:target="lookupAddress('to')">Find Address</span>
                                    <span wire:loading wire:target="lookupAddress('to')">Looking up…</span>
                                </x-secondary-button>
                            </div>

                            @if ($toLookupError)
                                <p class="text-sm text-rose-600">{{ $toLookupError }}</p>
                            @endif

                            @if (count($toSuggestions) > 0)
                                <div>
                                    <label class="block text-xs font-medium text-[#475569]">Select matching address</label>
                                    <select wire:change="selectSuggestion('to', $event.target.value)" class="mt-1 w-full rounded-lg border-gray-200 bg-[#FAF9F6] px-3 py-2.5 text-base sm:text-sm text-[#0F2942]">
                                        <option value="">Choose an address…</option>
                                        @foreach ($toSuggestions as $idx => $suggestion)
                                            <option value="{{ $idx }}">{{ $suggestion['label'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <x-input-label for="to-line1" :value="__('Address Line 1')" />
                                    <x-text-input wire:model="toLine1" id="to-line1" type="text" class="mt-1" placeholder="55 Piccadilly" />
                                    <x-input-error :messages="$errors->get('toLine1')" class="mt-1" />
                                </div>
                                <div>
                                    <x-input-label for="to-city" :value="__('Town / City')" />
                                    <x-text-input wire:model="toCity" id="to-city" type="text" class="mt-1" placeholder="Manchester" />
                                    <x-input-error :messages="$errors->get('toCity')" class="mt-1" />
                                </div>
                            </div>

                            @if ($requiresCustoms)
                                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 space-y-3">
                                    <p class="text-sm font-semibold text-[#0F2942]">
                                        Customs Declaration Required (Northern Ireland / Non-GB)
                                    </p>
                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <x-input-label for="customs-desc" :value="__('Item Description')" />
                                            <x-text-input wire:model="customsDescription" id="customs-desc" type="text" class="mt-1" placeholder="Cotton apparel" />
                                            <x-input-error :messages="$errors->get('customsDescription')" class="mt-1" />
                                        </div>
                                        <div>
                                            <x-input-label for="customs-value" :value="__('Declared Value (£)')" />
                                            <x-text-input wire:model="customsValueGbp" id="customs-value" type="number" step="1" min="1" class="mt-1 font-mono tabular-nums" placeholder="45" />
                                            <x-input-error :messages="$errors->get('customsValueGbp')" class="mt-1" />
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="hidden lg:flex justify-end pt-2">
                            <x-primary-button type="button" wire:click="nextStep">
                                Continue to Parcel &amp; Customs →
                            </x-primary-button>
                        </div>
                    </div>
                @elseif ($step === 2)
                    <!-- Step 2: Parcel & Cover -->
                    <div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-sm space-y-6">
                        <div>
                            <h1 class="font-display text-2xl font-bold text-[#0F2942]">Parcel Details &amp; Cover</h1>
                            <p class="mt-1 text-sm text-[#475569]">Confirm parcel contents and optional enhanced compensation cover.</p>
                        </div>

                        <div>
                            <x-input-label for="parcel-contents" :value="__('What are you sending?')" />
                            <x-text-input wire:model="parcelContents" id="parcel-contents" type="text" class="mt-1.5" placeholder="Clothing, books, electronics" />
                            <x-input-error :messages="$errors->get('parcelContents')" class="mt-1" />
                        </div>

                        <label class="flex items-start gap-3 rounded-xl border border-gray-200 bg-[#FAF9F6] p-4 cursor-pointer">
                            <input type="checkbox" wire:model.live="includeExtendedCover" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-[#0F2942] focus:ring-[#0F2942]" />
                            <div class="flex-1 flex items-center justify-between gap-4">
                                <div>
                                    <span class="block text-sm font-semibold text-[#0F2942]">Extended Parcel Cover (up to £250)</span>
                                    <span class="block text-xs text-[#475569]">Standard £20 carrier cover is already included.</span>
                                </div>
                                <span class="font-mono text-sm font-semibold tabular-nums text-[#0F2942]">+£1.50</span>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox" wire:model="acceptedProhibitedItems" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-[#E85D3F] focus:ring-[#E85D3F]" />
                            <span class="text-sm text-[#475569]">
                                I confirm this parcel contains no prohibited or restricted UK carrier items (aerosols, lithium batteries, flammable liquids).
                            </span>
                        </label>
                        <x-input-error :messages="$errors->get('acceptedProhibitedItems')" />

                        <div class="hidden lg:flex items-center justify-between pt-2">
                            <x-secondary-button wire:click="goToStep(1)">← Back</x-secondary-button>
                            <x-primary-button type="button" wire:click="nextStep">
                                Continue to Payment →
                            </x-primary-button>
                        </div>
                    </div>
                @else
                    <!-- Step 3: Stripe UK Payment Element + Confirm -->
                    <div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-sm space-y-6">
                        <div>
                            <h1 class="font-display text-2xl font-bold text-[#0F2942]">Pay &amp; Generate Label</h1>
                            <p class="mt-1 text-sm text-[#475569]">Secure UK GBP checkout. Your PDF shipping label will be ready immediately.</p>
                        </div>

                        <div>
                            <x-input-label for="cardholder-name" :value="__('Cardholder Name')" />
                            <x-text-input wire:model="cardholderName" id="cardholder-name" type="text" class="mt-1.5" placeholder="Alex Taylor" />
                            <x-input-error :messages="$errors->get('cardholderName')" class="mt-1" />
                        </div>

                        <!-- Stripe Payment Element Mount Container -->
                        <div class="rounded-xl border border-gray-200 bg-[#FAF9F6] p-5 space-y-3">
                            <div class="flex items-center justify-between text-xs font-medium text-[#475569]">
                                <span>Stripe UK Payment Element</span>
                                <span class="rounded-full bg-[#CCFBF1] px-2.5 py-0.5 font-semibold text-[#0D9488]">GBP (£)</span>
                            </div>
                            <div id="stripe-payment-element" class="rounded-lg border border-gray-200 bg-white p-4 text-sm text-[#475569]">
                                Card / Apple Pay / Google Pay checkout session ready for Phase 2 Stripe key configuration.
                            </div>
                        </div>

                        <div class="hidden lg:flex items-center justify-between pt-2">
                            <x-secondary-button wire:click="goToStep(2)">← Back</x-secondary-button>
                            <x-primary-button type="button" wire:click="completeBooking">
                                <span wire:loading.remove wire:target="completeBooking">Pay {{ $totalFormatted }} &amp; Get Label</span>
                                <span wire:loading wire:target="completeBooking">Generating label…</span>
                            </x-primary-button>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Right Sticky Order Summary -->
            <aside class="lg:col-span-4 lg:sticky lg:top-24 rounded-xl border border-gray-200 bg-white p-6 shadow-sm space-y-4">
                <h2 class="font-display text-base font-bold text-[#0F2942]">Order Summary</h2>

                <div class="space-y-2.5 text-sm border-y border-gray-100 py-4">
                    <div class="flex justify-between gap-2">
                        <span class="text-[#475569]">Service</span>
                        <span class="font-semibold text-[#0F2942] text-right">{{ $selectedQuote?->serviceName ?? 'Freightline UK Express Road' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-[#475569]">Route</span>
                        <span class="font-mono tabular-nums text-[#0F2942]">{{ $fromPostcode }} → {{ $toPostcode }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-[#475569]">Parcel</span>
                        <span class="font-mono tabular-nums text-[#0F2942]">{{ number_format($weight / 1000, 1) }} kg</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-[#475569]">Carriage</span>
                        <span class="font-mono tabular-nums text-[#0F2942]">{{ \App\Services\CarrierQuoteService::formatPence($basePence) }}</span>
                    </div>
                    @if ($includeExtendedCover)
                        <div class="flex justify-between gap-2">
                            <span class="text-[#475569]">Extended Cover</span>
                            <span class="font-mono tabular-nums text-[#0F2942]">£1.50</span>
                        </div>
                    @endif
                </div>

                <div class="flex items-baseline justify-between">
                    <span class="text-sm font-semibold text-[#0F2942]">Total</span>
                    <span class="font-display text-2xl font-bold tabular-nums text-[#0F2942]">{{ $totalFormatted }}</span>
                </div>
            </aside>
        </div>
    </div>

    <!-- Mobile Sticky Bottom Bar -->
    <div class="lg:hidden fixed bottom-0 inset-x-0 z-30 border-t border-gray-200 bg-white px-4 py-3 shadow-lg">
        <div class="flex items-center justify-between gap-4">
            <div>
                <span class="block text-xs text-[#475569]">Total</span>
                <span class="font-display text-lg font-bold tabular-nums text-[#0F2942]">{{ $totalFormatted }}</span>
            </div>

            @if ($step < 3)
                <x-primary-button type="button" wire:click="nextStep">
                    Continue →
                </x-primary-button>
            @else
                <x-primary-button type="button" wire:click="completeBooking">
                    Pay {{ $totalFormatted }} &amp; Get Label
                </x-primary-button>
            @endif
        </div>
    </div>
</div>
