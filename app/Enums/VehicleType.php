<?php

declare(strict_types=1);

namespace App\Enums;

enum VehicleType: string
{
    case SmallVan = 'small_van';
    case Sprinter = 'sprinter';
    case Luton = 'luton';
    case Truck75T = 'truck_7_5t';
    case Truck18T = 'truck_18t';
    case Artic44T = 'artic_44t';
    case Aircraft = 'aircraft';
    case OBC = 'obc';
}
