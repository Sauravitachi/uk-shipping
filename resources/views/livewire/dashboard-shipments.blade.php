<?php

declare(strict_types=1);

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Services\CarrierQuoteService;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function with(): array
    {
        $user = Auth::user();

        $stats = Shipment::query()
            ->where('user_id', $user->id)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status IN (?, ?, ?, ?) THEN 1 ELSE 0 END), 0) as active_count, '.
                'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as delivered_count, '.
                'COALESCE(SUM(CASE WHEN status != ? THEN quoted_price_pence ELSE 0 END), 0) as total_spent_pence',
                [
                    ShipmentStatus::Paid->value,
                    ShipmentStatus::LabelGenerated->value,
                    ShipmentStatus::InTransit->value,
                    ShipmentStatus::OutForDelivery->value,
                    ShipmentStatus::Delivered->value,
                    ShipmentStatus::Draft->value,
                ]
            )
            ->first();

        $shipments = Shipment::query()
            ->where('user_id', $user->id)
            ->with(['fromAddress', 'toAddress', 'latestTrackingEvent'])
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('order_ref', 'like', $term)
                        ->orWhere('tracking_number', 'like', $term)
                        ->orWhere('service_name', 'like', $term)
                        ->orWhereHas('toAddress', function ($addr) use ($term): void {
                            $addr->where('full_name', 'like', $term)
                                ->orWhere('postcode', 'like', $term);
                        });
                });
            })
            ->latest()
            ->paginate(15);

        return [
            'activeCount' => (int) ($stats?->active_count ?? 0),
            'deliveredCount' => (int) ($stats?->delivered_count ?? 0),
            'totalSpentFormatted' => CarrierQuoteService::formatPence((int) ($stats?->total_spent_pence ?? 0)),
            'shipments' => $shipments,
        ];
    }
}; ?>

<div class="space-y-6">
    <!-- 3 Summary Stats -->
    <div class="grid gap-5 sm:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <p class="text-sm font-medium text-[#475569]">Active Parcels</p>
            <p class="mt-2 font-display text-3xl font-bold tabular-nums text-[#0F2942]">{{ $activeCount }}</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <p class="text-sm font-medium text-[#475569]">Delivered</p>
            <p class="mt-2 font-display text-3xl font-bold tabular-nums text-[#0D9488]">{{ $deliveredCount }}</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <p class="text-sm font-medium text-[#475569]">Total Spent (£)</p>
            <p class="mt-2 font-display text-3xl font-bold tabular-nums text-[#0F2942]">{{ $totalSpentFormatted }}</p>
        </div>
    </div>

    <!-- Searchable Shipments Table -->
    <div class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-200 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="font-display text-base font-bold text-[#0F2942]">Recent Shipments</h3>
                <p class="text-xs text-[#475569]">Search by order ref, recipient, postcode, or tracking number.</p>
            </div>

            <div class="w-full sm:w-72">
                <x-text-input
                    wire:model.live.debounce.300ms="search"
                    type="search"
                    placeholder="Search postcode or ref…"
                />
            </div>
        </div>

        @if ($shipments->isEmpty())
            <div class="p-10 text-center space-y-4">
                <p class="font-display text-base font-bold text-[#0F2942]">
                    No consignments yet — book your first dispatch
                </p>
                <p class="text-sm text-[#475569]">
                    Compare Freightline road vans, European express, and air freight options in seconds.
                </p>
                <div>
                    <a href="{{ route('quotes') }}" wire:navigate class="inline-flex items-center rounded-lg bg-[#E85D3F] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D1482B]">
                        Book Your First Consignment →
                    </a>
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                    <thead class="bg-[#FAF9F6] text-xs font-semibold uppercase tracking-wider text-[#475569]">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Order Ref</th>
                            <th scope="col" class="px-5 py-3.5">Recipient &amp; Postcode</th>
                            <th scope="col" class="px-5 py-3.5">Carrier</th>
                            <th scope="col" class="px-5 py-3.5">Status</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Price (£)</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @foreach ($shipments as $shipment)
                            <tr class="hover:bg-[#FAF9F6]/60 transition">
                                <td class="px-5 py-4 font-mono text-xs text-[#0F2942]">
                                    {{ substr($shipment->order_ref, 0, 8) }}…
                                </td>
                                <td class="px-5 py-4">
                                    <span class="block font-medium text-[#0F2942]">{{ $shipment->toAddress?->full_name ?? 'Recipient' }}</span>
                                    <span class="block text-xs font-mono tabular-nums text-[#475569]">{{ $shipment->toAddress?->postcode }}</span>
                                </td>
                                <td class="px-5 py-4 text-[#475569]">
                                    {{ $shipment->service_name ?? 'Freightline Express' }}
                                </td>
                                <td class="px-5 py-4">
                                    <x-status-badge :status="$shipment->status" />
                                    @if ($shipment->latestTrackingEvent)
                                        <span class="mt-1 block text-xs text-[#475569]">
                                            {{ $shipment->latestTrackingEvent->location ?? 'UK Network' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right font-mono font-semibold tabular-nums text-[#0F2942]">
                                    {{ \App\Services\CarrierQuoteService::formatPence((int) ($shipment->quoted_price_pence ?? 0)) }}
                                </td>
                                <td class="px-5 py-4 text-right whitespace-nowrap space-x-3 text-xs font-semibold">
                                    <a href="{{ route('track.show', $shipment) }}" wire:navigate class="text-[#0F2942] hover:text-[#E85D3F]">
                                        Track
                                    </a>
                                    <a href="{{ route('shipments.label', $shipment) }}" class="text-[#0D9488] hover:underline">
                                        Download Label
                                    </a>
                                    <a
                                        href="{{ route('quotes', [
                                            'from' => $shipment->fromAddress?->postcode ?? 'CV34 6UW',
                                            'to' => $shipment->toAddress?->postcode ?? 'M1 1AE',
                                            'weight' => $shipment->weight_grams,
                                            'length' => $shipment->length_cm,
                                            'width' => $shipment->width_cm,
                                            'height' => $shipment->height_cm,
                                        ]) }}"
                                        wire:navigate
                                        class="text-[#E85D3F] hover:text-[#D1482B]"
                                    >
                                        Send Again
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($shipments->hasPages())
                <div class="p-4 border-t border-gray-200">
                    {{ $shipments->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
