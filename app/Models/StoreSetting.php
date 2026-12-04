<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class StoreSetting extends Model
{
    public const CACHE_KEY = 'store_settings.current';

    protected $fillable = [
        'name',
        'tagline',
        'email',
        'phone',
        'whatsapp',
        'address',
        'neighborhood',
        'city_state',
        'zip_code',
        'hours',
        'facade_photo',
        'maps_url',
        'waze_url',
        'maps_embed_url',
        'instagram_url',
        'facebook_url',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public static function current(): self
    {
        try {
            if (! Schema::hasTable('store_settings')) {
                return self::fromDefaults();
            }

            return Cache::rememberForever(self::CACHE_KEY, function (): self {
                return self::query()->first() ?? self::fromDefaults();
            });
        } catch (\Throwable) {
            return self::fromDefaults();
        }
    }

    public static function fromDefaults(): self
    {
        return new self([
            'name' => (string) config('store.name', 'Tobias Veículos'),
            'tagline' => 'Seminovos selecionados com procedência, perícia cautelar e transparência em cada negociação.',
            'email' => (string) config('store.email', config('mail.from.address', '')),
            'phone' => (string) config('store.phone', ''),
            'whatsapp' => (string) config('store.whatsapp', ''),
            'address' => (string) config('store.address', ''),
            'hours' => (string) config('store.hours', 'Segunda a Sexta: 08h30 às 18h30 • Sábado: 08h30 às 13h'),
        ]);
    }

    public function fullAddress(): string
    {
        $parts = array_filter([
            $this->address,
            $this->neighborhood,
            $this->city_state,
            $this->zip_code ? 'CEP '.$this->zip_code : null,
        ]);

        return implode(' • ', $parts);
    }

    public function facadePhotoUrl(): ?string
    {
        if (! $this->facade_photo) {
            return null;
        }

        return Storage::disk('public')->url($this->facade_photo);
    }

    public function resolvedMapsUrl(): ?string
    {
        if ($this->maps_url) {
            return $this->maps_url;
        }

        $query = $this->fullAddress();
        if ($query === '') {
            return null;
        }

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(($this->name ? $this->name.' - ' : '').$query);
    }

    public function resolvedWazeUrl(): ?string
    {
        if ($this->waze_url) {
            return $this->waze_url;
        }

        $query = $this->fullAddress();
        if ($query === '') {
            return null;
        }

        return 'https://waze.com/ul?q='.rawurlencode($query).'&navigate=yes';
    }
}
