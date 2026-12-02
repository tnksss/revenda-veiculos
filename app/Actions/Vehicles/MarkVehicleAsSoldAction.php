<?php

declare(strict_types=1);

namespace App\Actions\Vehicles;

use App\Enums\ConsignmentPayoutStatus;
use App\Enums\VehicleStatus;
use App\Models\Vehicle;

class MarkVehicleAsSoldAction
{
    public function execute(Vehicle $vehicle): Vehicle
    {
        $attributes = [
            'status' => VehicleStatus::Sold,
            'is_featured' => false,
        ];

        if ($vehicle->isConsigned() && ($vehicle->consignment_payout_status === null || $vehicle->consignment_payout_status === ConsignmentPayoutStatus::PendingSale)) {
            $attributes['consignment_payout_status'] = ConsignmentPayoutStatus::AwaitingTransfer;
        }

        $vehicle->update($attributes);

        return $vehicle->refresh();
    }
}
