<?php

declare(strict_types=1);

namespace App\Filament\Resources\VehicleResource\Pages;

use App\Filament\Resources\VehicleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateVehicle extends CreateRecord
{
    protected static string $resource = VehicleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        unset($data["fipe_brand_code"], $data["fipe_model_code"], $data["fipe_year_code"], $data["fipe_reference_price"]);

        return $data;
    }
}
