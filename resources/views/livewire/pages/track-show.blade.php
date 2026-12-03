<?php

declare(strict_types=1);

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Services\CarrierQuoteService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.public')] class extends Component
{
    public Shipment $shipment;

    public function mount(Shipment $shipment): void
    {
        $this->shipment = $shipment->load([
            'fromAddress',
            'toAddress',
            'trackingEvents' => fn ($q) => $q->orderByDesc('occurred_at'),
        ]);
    }

    public function with(): array
    {
        $steps = [
            ShipmentStatus::Paid->value => 'Order Placed',
            ShipmentStatus::LabelGenerated->value => 'Label Created',
            ShipmentStatus::InTransit->value => 'In Transit',
            ShipmentStatus::OutForDelivery->value => 'Out for Delivery',
            ShipmentStatus::Delivered->value => 'Delivered',
        ];

        $rank = match ($this->shipment->status) {
            ShipmentStatus::Draft => 0,
            ShipmentStatus::Paid => 1,
            ShipmentStatus::LabelGenerated => 2,
            ShipmentStatus::InTransit => 3,
            ShipmentStatus::OutForDelivery => 4,
            ShipmentStatus::Delivered => 5,
            ShipmentStatus::Failed => 2,
        };

        $user = Auth::user();
        $canDownloadLabel = $user !== null
            && ($this->shipment->user_id === $user->id || $user->is_admin);

        return [
            'steps' => array_values($steps),
            'activeRank' => $rank,
            'formattedPrice' => CarrierQuoteService::formatPence((int) ($this->shipment->quoted_price_pence ?? 0)),
            'canDownloadLabel' => $canDownloadLabel,
        ];
    }
}; ?>

<div class="py-8 sm:py-12">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 space-y-6">
        <!-- Label Ready Confirmation Banner -->
        @if ($shipment->status !== \App\Enums\ShipmentStatus::Draft)
            <div class="rounded-xl border border-[#0D9488]/25 bg-[#CCFBF1]/45 p-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <span class="inline-flex items-center rounded-full bg-[#CCFBF1] px-2.5 py-0.5 text-xs font-semibold text-[#0D9488]">
                        {{ $shipment->status->label() }}
                    </span>
                    <h1 class="mt-2 font-display text-xl font-bold text-[#0F2942]">
                        Your Freightline dispatch label is ready
                    </h1>
                    <p class="mt-1 text-sm text-[#475569]">
                        Order Ref: <span class="font-mono text-[#0F2942]">{{ $shipment->order_ref }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    @if ($shipment->tracking_number)
                        <div x-data="{ copied: false }">
                            <button
                                type="button"
                                @click="navigator.clipboard?.writeText('{{ $shipment->tracking_number }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-3.5 py-2 text-xs font-mono font-semibold text-[#0F2942] shadow-sm hover:bg-slate-50 transition"
                            >
                                <span>{{ $shipment->tracking_number }}</span>
                                <span x-text="copied ? 'Copied' : 'Copy'" class="text-[#0D9488]">Copy</span>
                            </button>
                        </div>
                    @endif

                    @if ($canDownloadLabel)
                        <a
                            href="{{ route('labels.download', $shipment) }}"
                            class="inline-flex items-center rounded-lg bg-[#E85D3F] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D1482B]"
                        >
                            Download Shipping Label (PDF)
                        </a>
                    @endif
                </div>
            </div>
        @endif

        <!-- 5-Step Progress Tracker -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-sm space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-bold text-[#0F2942]">
                        {{ $shipment->service_name ?? 'Freightline Time-Critical Dispatch' }}
                    </h2>
                    <p class="text-sm font-mono tabular-nums text-[#475569]">
                        {{ $shipment->fromAddress?->postcode }} → {{ $shipment->toAddress?->postcode }}
                        • {{ number_format($shipment->weight_grams / 1000, 1) }} kg
                        • {{ $formattedPrice }}
                    </p>
                </div>
                <x-status-badge :status="$shipment->status" />
            </div>

            <ol class="grid grid-cols-1 gap-3 sm:grid-cols-5">
                @foreach ($steps as $index => $stepLabel)
                    @php
                        $stepNumber = $index + 1;
                        $isDone = $stepNumber <= $activeRank;
                    @endphp
                    <li class="rounded-xl border p-3.5 {{ $isDone ? 'border-[#0D9488] bg-[#CCFBF1]/35' : 'border-gray-200 bg-[#FAF9F6]' }}">
                        <span class="block text-xs font-mono {{ $isDone ? 'text-[#0D9488] font-semibold' : 'text-[#475569]' }}">
                            Step {{ $stepNumber }}
                        </span>
                        <span class="mt-1 block text-sm font-semibold {{ $isDone ? 'text-[#0F2942]' : 'text-[#475569]' }}">
                            {{ $stepLabel }}
                        </span>
                    </li>
                @endforeach
            </ol>
        </div>

        <!-- Chronological Scan History -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-sm">
            <h2 class="font-display text-lg font-bold text-[#0F2942]">Tracking History</h2>

            @if ($shipment->trackingEvents->isEmpty())
                <div class="mt-4 rounded-xl border border-dashed border-gray-200 bg-[#FAF9F6] p-6 text-center text-sm text-[#475569]">
                    No carrier scan events recorded yet. Updates appear here as your parcel moves through UK hubs.
                </div>
            @else
                <ul class="mt-5 divide-y divide-gray-100">
                    @foreach ($shipment->trackingEvents as $event)
                        <li class="py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div class="flex items-center gap-3">
                                <x-status-badge :status="$event->status" />
                                <span class="text-sm font-medium text-[#0F2942]">
                                    {{ $event->location ?? 'Freightline UK & European Network' }}
                                </span>
                            </div>

                            <time class="text-xs font-mono tabular-nums text-[#475569]">
                                {{ $event->occurred_at->timezone('Europe/London')->format('d/m/Y H:i') }} (London)
                            </time>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
