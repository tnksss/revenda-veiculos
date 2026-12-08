<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financing_institution_rates', function (Blueprint $table): void {
            $table->id();
            $table->string('bank_code', 20)->unique();
            $table->string('bank_name');
            $table->decimal('min_monthly_rate', 6, 4);
            $table->decimal('avg_monthly_rate', 6, 4);
            $table->decimal('max_monthly_rate', 6, 4);
            $table->decimal('tac_amount', 10, 2)->default(850.00);
            $table->boolean('is_active')->default(true);
            $table->string('source', 30)->default('open_finance');
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('financing_institution_rates')->insert([
            [
                'bank_code' => '341',
                'bank_name' => 'Itaú Unibanco',
                'min_monthly_rate' => 1.4900,
                'avg_monthly_rate' => 1.8900,
                'max_monthly_rate' => 2.4500,
                'tac_amount' => 890.00,
                'is_active' => true,
                'source' => 'open_finance',
                'synced_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'bank_code' => '033',
                'bank_name' => 'Santander Financiamentos',
                'min_monthly_rate' => 1.5200,
                'avg_monthly_rate' => 1.9400,
                'max_monthly_rate' => 2.5200,
                'tac_amount' => 920.00,
                'is_active' => true,
                'source' => 'open_finance',
                'synced_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'bank_code' => '655',
                'bank_name' => 'Banco BV',
                'min_monthly_rate' => 1.5500,
                'avg_monthly_rate' => 1.9800,
                'max_monthly_rate' => 2.5900,
                'tac_amount' => 950.00,
                'is_active' => true,
                'source' => 'open_finance',
                'synced_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'bank_code' => '623',
                'bank_name' => 'Banco PAN',
                'min_monthly_rate' => 1.5900,
                'avg_monthly_rate' => 2.0500,
                'max_monthly_rate' => 2.6800,
                'tac_amount' => 960.00,
                'is_active' => true,
                'source' => 'open_finance',
                'synced_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'bank_code' => '237',
                'bank_name' => 'Bradesco Financiamentos',
                'min_monthly_rate' => 1.4800,
                'avg_monthly_rate' => 1.8700,
                'max_monthly_rate' => 2.4200,
                'tac_amount' => 880.00,
                'is_active' => true,
                'source' => 'open_finance',
                'synced_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'bank_code' => '001',
                'bank_name' => 'Banco do Brasil',
                'min_monthly_rate' => 1.4200,
                'avg_monthly_rate' => 1.7900,
                'max_monthly_rate' => 2.3000,
                'tac_amount' => 790.00,
                'is_active' => true,
                'source' => 'open_finance',
                'synced_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'bank_code' => '104',
                'bank_name' => 'Caixa Econômica Federal',
                'min_monthly_rate' => 1.3900,
                'avg_monthly_rate' => 1.7600,
                'max_monthly_rate' => 2.2500,
                'tac_amount' => 750.00,
                'is_active' => true,
                'source' => 'open_finance',
                'synced_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'bank_code' => '336',
                'bank_name' => 'C6 Bank',
                'min_monthly_rate' => 1.5400,
                'avg_monthly_rate' => 1.9600,
                'max_monthly_rate' => 2.5500,
                'tac_amount' => 890.00,
                'is_active' => true,
                'source' => 'open_finance',
                'synced_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('financing_institution_rates');
    }
};
