<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class FinancingInstitutionRate extends Model
{
    protected $fillable = [
        'bank_code',
        'bank_name',
        'min_monthly_rate',
        'avg_monthly_rate',
        'max_monthly_rate',
        'tac_amount',
        'is_active',
        'source',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'min_monthly_rate' => 'float',
            'avg_monthly_rate' => 'float',
            'max_monthly_rate' => 'float',
            'tac_amount' => 'float',
            'is_active' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function effectiveRateForVehicleYear(?int $yearModel): float
    {
        $age = $yearModel ? max(0, now()->year - $yearModel) : 3;

        if ($age >= 10) {
            return round(($this->avg_monthly_rate * 0.35) + ($this->max_monthly_rate * 0.65), 4);
        }

        if ($age >= 6) {
            return round(($this->avg_monthly_rate + $this->max_monthly_rate) / 2, 4);
        }

        return $this->avg_monthly_rate;
    }
}
