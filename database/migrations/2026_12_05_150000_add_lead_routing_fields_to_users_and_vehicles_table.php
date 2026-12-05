<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('receives_leads')->default(true)->after('is_active');
        });

        Schema::table('vehicles', function (Blueprint $table): void {
            $table->string('consignment_lead_routing')->default('queue')->after('acquisition_type');
            $table->foreignId('consignment_seller_id')->nullable()->after('consignment_lead_routing')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('consignment_seller_id');
            $table->dropColumn('consignment_lead_routing');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('receives_leads');
        });
    }
};
