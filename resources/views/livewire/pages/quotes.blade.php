<?php

declare(strict_types=1);

use App\Services\CarrierQuoteService;
use App\Services\UkPostcodeLookupService;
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

    public string $filter = 'all';

    public bool $showEditor = false;

    public string $editWeightKg = '2';

    public ?string $quoteError = null;

    public function mount(UkPostcodeLookupService $postcodes): void
    {
        $this->from = $postcodes->normalize($this->from);
        $this->to = $postcodes->normalize($this->to);
        $this->weight = max(100, min(30000, $this->weight));
        $this->editWeightKg = number_format($this->weight / 1000, 1, '.', '');
    }

    public function setFilter(string $filter): void
    {
        $this->filter = $filter;
    }

    public function updateParcel(UkPostcodeLookupService $postcodes): void
    {
        $this->from = $postcodes->normalize($this->from);
        $this->to = $postcodes->normalize($this->to);

        $this->validate([
            'from' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail) use ($postcodes): void {
                    if (! $postcodes->isValid((string) $value)) {
                        $fail('Origin postcode must be a valid UK postcode.');
                    }
                },
            ],
            'to' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail) use ($postcodes): void {
                    if (! $postcodes->isValid((string) $value)) {
                        $fail('Destination postcode must be a valid UK postcode.');
                    }
                },
            ],
            'editWeightKg' => ['required', 'numeric', 'min:0.1', 'max:30'],
            'length' => ['required', 'integer', 'min:1', 'max:200'],
            'width' => ['required', 'integer', 'min:1', 'max:200'],
            'height' => ['required', 'integer', 'min:1', 'max:200'],
        ]);

        $this->weight = max(100, (int) round((float) $this->editWeightKg * 1000));
        $this->quoteError = null;
        $this->showEditor = false;
    }

    public function with(CarrierQuoteService $quotes): array
    {
        $this->quoteError = null;

        try {
            $options = $quotes->getQuotes(
                $this->from,
                $this->to,
                $this->weight,
                $this->length,
                $this->width,
                $this->height,
            );
        } catch (InvalidArgumentException $e) {
            $this->quoteError = $e->getMessage();
            $options = [];
        }

        $filtered = match ($this->filter) {
            'cheapest' => collect($options)->sortBy('pricePence')->values()->all(),
            'fastest' => collect($options)->sortBy('etaHours')->values()->all(),
            'drop_off' => collect($options)->filter(fn ($q): bool => $q->dropoffType === 'drop_off')->values()->all(),
            'collection' => collect($options)->filter(fn ($q): bool => $q->dropoffType === 'collection')->values()->all(),
            default => $options,
        };

        return [
            'quoteOptions' => $filtered,
        ];
    }
}; ?>

<div class="py-8 sm:py-12">
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 space-y-6">
        <!-- Top Summary Bar -->
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-medium text-[#475569]">Freightline Carriers — Consignment Quote</p>
                    <div class="mt-1 flex flex-wrap items-center gap-2.5">
                        <span class="font-display text-xl font-bold font-mono tabular-nums text-[#0F2942]">{{ $from }}</span>
                        <span class="text-[#475569]">→</span>
                        <span class="font-display text-xl font-bold font-mono tabular-nums text-[#0F2942]">{{ $to }}</span>
                        <span class="text-gray-300">•</span>
                        <span class="text-sm font-mono tabular-nums text-[#475569]">
                            {{ number_format($weight / 1000, 1) }} kg ({{ $length }}×{{ $width }}×{{ $height }} cm)
                        </span>
                    </div>
                </div>

                <x-secondary-button wire:click="$toggle('showEditor')">
                    {{ $showEditor ? 'Close Editor' : 'Edit Parcel' }}
                </x-secondary-button>
            </div>

            @if ($showEditor)
                <form wire:submit="updateParcel" class="mt-5 border-t border-gray-200 pt-5 grid grid-cols-1 gap-4 sm:grid-cols-6">
                    <div class="sm:col-span-2">
                        <x-input-label for="edit-from" :value="__('From Postcode')" />
                        <x-text-input wire:model="from" id="edit-from" type="text" class="mt-1 font-mono uppercase tabular-nums" />
                        <x-input-error :messages="$errors->get('from')" class="mt-1" />
                    </div>

                    <div class="sm:col-span-2">
                        <x-input-label for="edit-to" :value="__('To Postcode')" />
                        <x-text-input wire:model="to" id="edit-to" type="text" class="mt-1 font-mono uppercase tabular-nums" />
                        <x-input-error :messages="$errors->get('to')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="edit-weight" :value="__('Weight (kg)')" />
                        <x-text-input wire:model="editWeightKg" id="edit-weight" type="number" step="0.1" min="0.1" max="30" class="mt-1 font-mono tabular-nums" />
                        <x-input-error :messages="$errors->get('editWeightKg')" class="mt-1" />
                    </div>

                    <div class="flex items-end">
                        <x-primary-button class="w-full">Update</x-primary-button>
                    </div>
                </form>
            @endif
        </div>

        <!-- Filter Tabs -->
        <div class="flex flex-wrap items-center gap-2">
            @foreach ([
                'all' => 'All Services',
                'cheapest' => 'Cheapest',
                'fastest' => 'Fastest',
                'drop_off' => 'Drop-Off',
                'collection' => 'Home Collection',
            ] as $key => $label)
                <button
                    type="button"
                    wire:click="setFilter('{{ $key }}')"
                    class="rounded-full px-4 py-2 text-sm font-medium transition {{ $filter === $key ? 'bg-[#0F2942] text-white shadow-sm' : 'bg-white text-[#475569] border border-gray-200 hover:border-gray-300 hover:text-[#0F2942]' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <!-- Skeleton Loader while filtering / updating -->
        <div wire:loading.flex wire:target="setFilter, updateParcel" class="flex-col gap-3">
            @for ($i = 0; $i < 3; $i++)
                <div class="animate-pulse rounded-xl border border-gray-200 bg-white p-5 flex items-center justify-between">
                    <div class="space-y-2">
                        <div class="h-4 w-44 rounded bg-slate-200"></div>
                        <div class="h-3 w-32 rounded bg-slate-100"></div>
                    </div>
                    <div class="h-9 w-28 rounded-lg bg-slate-200"></div>
                </div>
            @endfor
        </div>

        <!-- Error / Empty States & Courier Rows -->
        <div wire:loading.remove wire:target="setFilter, updateParcel" class="space-y-3">
            @if ($quoteError)
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-6 text-sm text-rose-800">
                    <p class="font-semibold">We couldn't fetch courier quotes for those postcodes.</p>
                    <p class="mt-1">{{ $quoteError }}</p>
                </div>
            @elseif (count($quoteOptions) === 0)
                <div class="rounded-xl border border-gray-200 bg-white p-8 text-center">
                    <p class="font-display text-base font-bold text-[#0F2942]">No services match this filter</p>
                    <p class="mt-1 text-sm text-[#475569]">Try switching back to All Services to see every Freightline road and air option.</p>
                </div>
            @else
                @foreach ($quoteOptions as $option)
                    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-gray-300">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-start gap-4">
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#FAF9F6] border border-gray-200 font-display text-xs font-bold uppercase text-[#0F2942]">
                                    {{ strtoupper(substr($option->carrierName, 0, 4)) }}
                                </div>

                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="font-display text-base font-bold text-[#0F2942]">
                                            {{ $option->serviceName }}
                                        </h3>
                                        @if ($option->badge)
                                            <span class="rounded-full bg-[#CCFBF1] px-2.5 py-0.5 text-xs font-semibold text-[#0D9488]">
                                                {{ $option->badge }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="mt-1 flex flex-wrap items-center gap-2.5 text-sm text-[#475569]">
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-[#0F2942]">
                                            {{ $option->dropoffType === 'collection' ? 'Collection' : 'Drop-Off' }}
                                        </span>
                                        <span>{{ $option->etaLabel }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-5 sm:justify-end border-t border-gray-100 pt-3 sm:border-0 sm:pt-0">
                                <div class="text-left sm:text-right">
                                    <span class="block text-xs text-[#475569]">Total (inc. label)</span>
                                    <span class="font-display text-2xl font-bold tabular-nums text-[#0F2942]">
                                        {{ $option->formattedPrice() }}
                                    </span>
                                </div>

                                <a
                                    href="{{ route('book', [
                                        'from' => $from,
                                        'to' => $to,
                                        'weight' => $weight,
                                        'length' => $length,
                                        'width' => $width,
                                        'height' => $height,
                                        'service' => $option->id,
                                    ]) }}"
                                    wire:navigate
                                    class="inline-flex items-center rounded-lg bg-[#E85D3F] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D1482B] focus:outline-none focus:ring-2 focus:ring-[#E85D3F] focus:ring-offset-2"
                                >
                                    Select &amp; Book
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</div>
