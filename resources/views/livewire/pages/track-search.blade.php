<?php

declare(strict_types=1);

use App\Models\Shipment;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.public')] class extends Component
{
    public string $reference = '';

    public ?string $searchError = null;

    public function findShipment(): void
    {
        $this->searchError = null;

        $this->validate([
            'reference' => ['required', 'string', 'max:100'],
        ]);

        $query = trim($this->reference);

        $shipment = Shipment::query()
            ->where('order_ref', $query)
            ->orWhere('tracking_number', $query)
            ->first();

        if (! $shipment) {
            $this->searchError = 'No parcel matched that order reference or tracking number.';

            return;
        }

        $this->redirect(route('track.show', $shipment), navigate: true);
    }
}; ?>

<div class="py-12 sm:py-20">
    <div class="mx-auto max-w-xl px-4 sm:px-6 lg:px-8">
        <div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-sm">
            <h1 class="font-display text-2xl font-bold text-[#0F2942]">Track a Freightline Consignment</h1>
            <p class="mt-1.5 text-sm text-[#475569]">
                Enter your Freightline Order Reference (UUID) or consignment tracking number.
            </p>

            <form wire:submit="findShipment" class="mt-6 space-y-4">
                <div>
                    <x-input-label for="track-reference" :value="__('Order Reference or Tracking Number')" />
                    <x-text-input
                        wire:model="reference"
                        id="track-reference"
                        type="text"
                        class="mt-1.5 font-mono tabular-nums"
                        placeholder="e.g. FR123456789GB or order UUID"
                        required
                    />
                    <x-input-error :messages="$errors->get('reference')" class="mt-1.5" />
                </div>

                @if ($searchError)
                    <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        {{ $searchError }}
                    </div>
                @endif

                <x-primary-button class="w-full py-3">
                    <span wire:loading.remove wire:target="findShipment">Track Parcel →</span>
                    <span wire:loading wire:target="findShipment">Searching…</span>
                </x-primary-button>
            </form>
        </div>
    </div>
</div>
