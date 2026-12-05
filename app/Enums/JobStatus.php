<?php

declare(strict_types=1);

namespace App\Enums;

enum JobStatus: string
{
    case PendingDispatch = 'pending_dispatch';
    case DriverAssigned = 'driver_assigned';
    case EnRouteCollection = 'en_route_collection';
    case Collected = 'collected';
    case AtCustoms = 'at_customs';
    case InTransit = 'in_transit';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
}
