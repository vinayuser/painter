<?php

namespace App\Models;

use App\Enums\DeliveryVehicle;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

#[Fillable([
    'vehicle_type', 'label', 'flat_fee', 'min_kg', 'max_kg', 'load_guide', 'sort_order', 'is_active',
])]
class DeliveryVehicleRate extends Model
{
    /** @var Collection<string, self>|null */
    protected static ?Collection $activeMemo = null;

    protected function casts(): array
    {
        return [
            'vehicle_type' => DeliveryVehicle::class,
            'flat_fee' => 'decimal:2',
            'min_kg' => 'decimal:3',
            'max_kg' => 'decimal:3',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function flushCache(): void
    {
        static::$activeMemo = null;
    }

    /**
     * Active rates ordered by max kg, keyed by vehicle_type value.
     * Request-level memo only (do not persist Eloquent models in app cache).
     *
     * @return Collection<string, self>
     */
    public static function cachedActive(): Collection
    {
        if (static::$activeMemo instanceof Collection) {
            return static::$activeMemo;
        }

        static::$activeMemo = self::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('max_kg')
            ->get()
            ->keyBy(fn (self $rate) => $rate->vehicle_type->value);

        return static::$activeMemo;
    }

    public static function forVehicle(DeliveryVehicle|string|null $vehicle): ?self
    {
        if ($vehicle === null) {
            return null;
        }

        $key = $vehicle instanceof DeliveryVehicle ? $vehicle->value : $vehicle;

        return self::cachedActive()->get($key);
    }

    public function rangeLabel(): string
    {
        $min = rtrim(rtrim(number_format((float) $this->min_kg, 2, '.', ''), '0'), '.');
        $max = rtrim(rtrim(number_format((float) $this->max_kg, 2, '.', ''), '0'), '.');

        return $min.'–'.$max.' kg';
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::flushCache());
        static::deleted(fn () => self::flushCache());
    }
}
