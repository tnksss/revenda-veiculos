<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ConsignmentCommissionType;
use App\Enums\ConsignmentLocation;
use App\Enums\ConsignmentPayoutStatus;
use App\Enums\FuelType;
use App\Enums\TransmissionType;
use App\Enums\VehicleAcquisitionType;
use App\Enums\VehicleStatus;
use App\Observers\VehicleObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Image\Enums\AlignPosition;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Enums\Unit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property string|null $plate
 * @property VehicleAcquisitionType $acquisition_type
 * @property ConsignmentCommissionType|null $consignment_commission_type
 * @property ConsignmentLocation|null $consignment_location
 * @property ConsignmentPayoutStatus|null $consignment_payout_status
 * @property VehicleStatus $status
 * @property FuelType $fuel_type
 * @property TransmissionType $transmission
 */
#[ObservedBy([VehicleObserver::class])]
class Vehicle extends Model implements HasMedia
{
    /** @use HasFactory<\Database\Factories\VehicleFactory> */
    use HasFactory;
    use InteractsWithMedia;
    use SoftDeletes;

    protected $fillable = [
        'brand',
        'model',
        'version',
        'slug',
        'year_manufacture',
        'year_model',
        'mileage',
        'price',
        'minimum_price',
        'cost_price',
        'plate',
        'color',
        'transmission',
        'fuel_type',
        'status',
        'acquisition_type',
        'consignment_lead_routing',
        'consignment_seller_id',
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
        'is_featured',
        'description',
        'features',
        'internal_notes',
        'created_by',
        'sold_at',
    ];

    protected $hidden = [
        'plate',
        'cost_price',
        'minimum_price',
        'internal_notes',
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
    ];

    protected function casts(): array
    {
        return [
            'year_manufacture' => 'integer',
            'year_model' => 'integer',
            'mileage' => 'integer',
            'price' => 'decimal:2',
            'minimum_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'consignment_commission_value' => 'decimal:2',
            'consignor_net_amount' => 'decimal:2',
            'consignment_accepts_trade' => 'boolean',
            'consignment_paid_at' => 'datetime',
            'is_featured' => 'boolean',
            'features' => 'array',
            'transmission' => TransmissionType::class,
            'fuel_type' => FuelType::class,
            'status' => VehicleStatus::class,
            'acquisition_type' => VehicleAcquisitionType::class,
            'consignment_location' => ConsignmentLocation::class,
            'consignment_commission_type' => ConsignmentCommissionType::class,
            'consignment_payout_status' => ConsignmentPayoutStatus::class,
            'sold_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Vehicle $vehicle): void {
            if (empty($vehicle->slug)) {
                $baseSlug = Str::slug("{$vehicle->brand} {$vehicle->model} {$vehicle->version} {$vehicle->year_model}");
                $vehicle->slug = "{$baseSlug}-".strtolower(Str::random(6));
            }
        });
    }

    public function isConsigned(): bool
    {
        return $this->acquisition_type === VehicleAcquisitionType::Consigned;
    }

    public function calculateEstimatedStoreMargin(): float
    {
        $salePrice = (float) $this->price;

        if (! $this->isConsigned()) {
            return $this->cost_price !== null
                ? max(0.0, $salePrice - (float) $this->cost_price)
                : 0.0;
        }

        $commValue = (float) ($this->consignment_commission_value ?? 0);
        $netOwner = (float) ($this->consignor_net_amount ?? 0);

        return match ($this->consignment_commission_type) {
            ConsignmentCommissionType::Percentage => round($salePrice * ($commValue / 100), 2),
            ConsignmentCommissionType::FixedFee => $commValue,
            ConsignmentCommissionType::NetToOwner => max(0.0, $salePrice - $netOwner),
            default => 0.0,
        };
    }

    /** @return Attribute<string|null, string|null> */
    protected function plate(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value !== null
                ? strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $value))
                : null,
        );
    }

    /** @return Attribute<string, never> */
    protected function plateEnding(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->plate !== null && $this->plate !== ''
                ? substr($this->plate, -1)
                : '*',
        );
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gallery')
            ->useDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->nonQueued()
            ->fit(Fit::Crop, 480, 300)
            ->format('webp');

        $large = $this->addMediaConversion('large')
            ->nonQueued();

        $large->fit(Fit::Max, 1280, 800)
            ->format('webp');

        $watermarkPath = public_path('images/watermark.png');

        if (file_exists($watermarkPath)) {
            $large->watermark(
                watermarkImage: $watermarkPath,
                position: AlignPosition::BottomRight,
                paddingX: 24,
                paddingY: 24,
                paddingUnit: Unit::Pixel,
                width: 22,
                widthUnit: Unit::Percent,
                alpha: 85,
            );
        }
    }

    public function getCoverUrlAttribute(): ?string
    {
        $url = $this->getFirstMediaUrl('gallery', 'thumb');

        return $url !== '' ? $url : null;
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function consignmentSeller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'consignment_seller_id');
    }

    /** @return HasMany<VehicleLog, $this> */
    public function logs(): HasMany
    {
        return $this->hasMany(VehicleLog::class)->latest();
    }

    /** @return HasMany<Lead, $this> */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->whereIn('status', [
            VehicleStatus::Available->value,
            VehicleStatus::Reserved->value,
        ]);
    }

    public function recordMinimumPriceConsultation(?User $user, ?string $context = null): void
    {
        $consultor = $user !== null ? $user->name : 'Usuário';
        $formattedMin = $this->minimum_price !== null
            ? 'R$ '.number_format((float) $this->minimum_price, 2, ',', '.')
            : 'sem piso cadastrado';

        $suffix = $context !== null && $context !== '' ? " ({$context})" : '';

        $this->logs()->create([
            'user_id' => $user?->id,
            'action' => 'minimum_price_consulted',
            'new_value' => $formattedMin,
            'notes' => "{$consultor} consultou o piso de negociação ({$formattedMin}){$suffix}.",
            'created_at' => now(),
        ]);
    }

    /** @return HasMany<SiteEvent, $this> */
    public function siteEvents(): HasMany
    {
        return $this->hasMany(SiteEvent::class);
    }
}
