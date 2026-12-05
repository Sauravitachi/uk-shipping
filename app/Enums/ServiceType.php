<?php

declare(strict_types=1);

namespace App\Enums;

enum ServiceType: string
{
    case TimeCriticalRoad = 'time_critical_road';
    case RoadFreight = 'road_freight';
    case AirFreight = 'air_freight';
    case AirCharter = 'air_charter';
    case OnboardCourier = 'onboard_courier';
    case Warehousing = 'warehousing';
}
