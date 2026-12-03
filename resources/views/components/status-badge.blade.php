@props(['status'])

@php
    use App\Enums\ShipmentStatus;

    $resolved = $status instanceof ShipmentStatus
        ? $status
        : ShipmentStatus::tryFrom((string) $status);

    $classes = match ($resolved) {
        ShipmentStatus::Delivered => 'bg-[#CCFBF1] text-[#0D9488]',
        ShipmentStatus::InTransit, ShipmentStatus::OutForDelivery => 'bg-sky-50 text-[#0F2942]',
        ShipmentStatus::LabelGenerated, ShipmentStatus::Paid => 'bg-slate-100 text-[#0F2942]',
        ShipmentStatus::Failed => 'bg-rose-50 text-rose-700',
        default => 'bg-amber-50 text-amber-800',
    };

    $label = $resolved?->label() ?? ucfirst(str_replace('_', ' ', (string) $status));
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {$classes}"]) }}>
    {{ $label }}
</span>
