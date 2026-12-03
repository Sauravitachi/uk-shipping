<?php

declare(strict_types=1);

namespace App\Enums;

enum ShipmentStatus: string
{
    case Draft = 'draft';
    case Paid = 'paid';
    case LabelGenerated = 'label_generated';
    case InTransit = 'in_transit';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Failed = 'failed';

    /**
     * Human-readable label for display in UI and logs.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Paid => 'Paid',
            self::LabelGenerated => 'Label Generated',
            self::InTransit => 'In Transit',
            self::OutForDelivery => 'Out for Delivery',
            self::Delivered => 'Delivered',
            self::Failed => 'Failed',
        };
    }
}
