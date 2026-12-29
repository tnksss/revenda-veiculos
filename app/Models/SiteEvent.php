<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteEvent extends Model
{
    public const TYPE_PAGE_VIEW = 'page_view';

    public const TYPE_VEHICLE_VIEW = 'vehicle_view';

    public const TYPE_FINANCING_SIMULATE = 'financing_simulate';

    public const TYPE_WHATSAPP_CLICK = 'whatsapp_click';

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

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePageOrVehicleViews(Builder $query): Builder
    {
        return $query->whereIn('event_type', [self::TYPE_PAGE_VIEW, self::TYPE_VEHICLE_VIEW]);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVehicleViews(Builder $query): Builder
    {
        return $query->where('event_type', self::TYPE_VEHICLE_VIEW);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeFinancingSimulations(Builder $query): Builder
    {
        return $query->where('event_type', self::TYPE_FINANCING_SIMULATE);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeWhatsappClicks(Builder $query): Builder
    {
        return $query->where('event_type', self::TYPE_WHATSAPP_CLICK);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSince(Builder $query, CarbonInterface $from): Builder
    {
        return $query->where('created_at', '>=', $from);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeBetweenDates(Builder $query, CarbonInterface $from, CarbonInterface $to): Builder
    {
        return $query
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $to);
    }
}
