<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'vehicle_id',
        'event_type',
        'path',
        'ip_hash',
        'device_type',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'referer',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}