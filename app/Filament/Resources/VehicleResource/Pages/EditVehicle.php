<?php

declare(strict_types=1);

namespace App\Filament\Resources\VehicleResource\Pages;

use App\Filament\Actions\ViewVehicleMinimumPriceAction;
use App\Filament\Resources\VehicleResource;
use App\Models\Vehicle;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;

class EditVehicle extends EditRecord
{
    protected static string $resource = VehicleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewVehicleMinimumPriceAction::make(
                resolveVehicle: fn (): ?Vehicle => $this->record instanceof Vehicle ? $this->record : null,
                context: 'Ficha do Veículo',
            ),
            Actions\DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        if ($this->record instanceof Vehicle) {
            $data['plate'] = $this->record->plate;
            $data['cost_price'] = $this->record->cost_price;
            $data['minimum_price'] = $this->record->minimum_price;
            $data['internal_notes'] = $this->record->internal_notes;
            $data['acquisition_type'] = $this->record->acquisition_type?->value ?? $this->record->acquisition_type;
            $data['consignment_lead_routing'] = $this->record->consignment_lead_routing ?? 'queue';
            $data['consignment_seller_id'] = $this->record->consignment_seller_id;
            $data['consignment_location'] = $this->record->consignment_location?->value ?? $this->record->consignment_location;
            $data['consignor_name'] = $this->record->consignor_name;
            $data['consignor_document'] = $this->record->consignor_document;
            $data['consignor_phone'] = $this->record->consignor_phone;
            $data['consignor_pix_key'] = $this->record->consignor_pix_key;
            $data['consignment_commission_type'] = $this->record->consignment_commission_type?->value ?? $this->record->consignment_commission_type;
            $data['consignment_commission_value'] = $this->record->consignment_commission_value;
            $data['consignor_net_amount'] = $this->record->consignor_net_amount;
            $data['consignment_accepts_trade'] = (bool) $this->record->consignment_accepts_trade;
            $data['consignment_payout_status'] = $this->record->consignment_payout_status?->value ?? $this->record->consignment_payout_status;
            $data['consignment_paid_at'] = $this->record->consignment_paid_at;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return Arr::except($data, [
            'fipe_brand_code',
            'fipe_model_code',
            'fipe_year_code',
            'fipe_reference_price',
        ]);
    }
}
