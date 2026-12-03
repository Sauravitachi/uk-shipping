<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    /**
     * Determine whether the user can view or download labels for the shipment.
     */
    public function view(User $user, Shipment $shipment): bool
    {
        return $shipment->user_id === $user->id || (bool) $user->is_admin;
    }
}
