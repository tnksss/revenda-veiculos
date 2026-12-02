<?php

declare(strict_types=1);

use App\Enums\ConsignmentCommissionType;
use App\Enums\ConsignmentLocation;
use App\Enums\ConsignmentPayoutStatus;
use App\Enums\VehicleAcquisitionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table): void {
            $table->string('acquisition_type')
                ->default(VehicleAcquisitionType::Own->value)
                ->after('status')
                ->index();
            $table->string('consignment_location')
                ->default(ConsignmentLocation::OnSite->value)
                ->nullable()
                ->after('acquisition_type');
            $table->string('consignor_name')->nullable()->after('consignment_location');
            $table->string('consignor_document', 20)->nullable()->after('consignor_name');
            $table->string('consignor_phone', 25)->nullable()->after('consignor_document');
            $table->string('consignor_pix_key')->nullable()->after('consignor_phone');
            $table->string('consignment_commission_type')
                ->default(ConsignmentCommissionType::Percentage->value)
                ->nullable()
                ->after('consignor_pix_key');
            $table->decimal('consignment_commission_value', 12, 2)->nullable()->after('consignment_commission_type');
            $table->decimal('consignor_net_amount', 12, 2)->nullable()->after('consignment_commission_value');
            $table->boolean('consignment_accepts_trade')->default(false)->after('consignor_net_amount');
            $table->string('consignment_payout_status')
                ->default(ConsignmentPayoutStatus::PendingSale->value)
                ->nullable()
                ->after('consignment_accepts_trade')
                ->index();
            $table->timestamp('consignment_paid_at')->nullable()->after('consignment_payout_status');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table): void {
            $table->dropColumn([
                'acquisition_type',
                'consignment_location',
                'consignor_name',
                'consignor_document',
                'consignor_phone',
                'consignor_pix_key',
                'consignment_commission_type',
                'consignment_commission_value',
                'consignor_net_amount',
                'consignment_accepts_trade',
                'consignment_payout_status',
                'consignment_paid_at',
            ]);
        });
    }
};
