<?php

namespace App\Enums;

use App\Models\DeliveryVehicleRate;

enum DeliveryVehicle: string
{
    case Bike = 'bike';
    case Erickshaw = 'erickshaw';
    case Auto = 'auto';
    case TataAce = 'tata_ace';

    public function label(): string
    {
        return DeliveryVehicleRate::forVehicle($this)?->label
            ?? match ($this) {
                self::Bike => 'Bike / Scooty',
                self::Erickshaw => 'E-rickshaw',
                self::Auto => 'Auto (passenger)',
                self::TataAce => 'Tata Ace',
            };
    }

    public function flatFee(): float
    {
        $fee = DeliveryVehicleRate::forVehicle($this)?->flat_fee;

        return $fee !== null ? (float) $fee : match ($this) {
            self::Bike => 100.0,
            self::Erickshaw => 200.0,
            self::Auto => 300.0,
            self::TataAce => 500.0,
        };
    }

    public function maxKg(): float
    {
        $max = DeliveryVehicleRate::forVehicle($this)?->max_kg;

        return $max !== null ? (float) $max : match ($this) {
            self::Bike => 100.0,
            self::Erickshaw => 300.0,
            self::Auto => 500.0,
            self::TataAce => 1200.0,
        };
    }

    public function minKg(): float
    {
        $min = DeliveryVehicleRate::forVehicle($this)?->min_kg;

        return $min !== null ? (float) $min : match ($this) {
            self::Bike => 0.0,
            self::Erickshaw => 100.0,
            self::Auto => 300.0,
            self::TataAce => 500.0,
        };
    }

    public function loadGuide(): string
    {
        return DeliveryVehicleRate::forVehicle($this)?->load_guide
            ?? match ($this) {
                self::Bike => 'Max ~2 buckets/bags (40kg) + 1 polythene · 0–100 kg',
                self::Erickshaw => 'Max ~6 buckets + 2 bags, or 8×40kg bags · 100–300 kg',
                self::Auto => 'Max ~10 buckets or 12×40kg bags · 300–500 kg',
                self::TataAce => 'Max ~40 buckets or 30×40kg bags · 500–1200 kg',
            };
    }

    public function rangeLabel(): string
    {
        return DeliveryVehicleRate::forVehicle($this)?->rangeLabel()
            ?? ($this->minKg().'–'.$this->maxKg().' kg');
    }

    /**
     * Pick vehicle for payload using admin-configured max kg (ordered by sort / max).
     */
    public static function forPayloadKg(float $kg): self
    {
        $rates = DeliveryVehicleRate::cachedActive()->sortBy(fn (DeliveryVehicleRate $r) => (float) $r->max_kg);

        foreach ($rates as $rate) {
            if ($kg <= (float) $rate->max_kg) {
                return $rate->vehicle_type;
            }
        }

        $largest = $rates->last();
        $limit = $largest ? (float) $largest->max_kg : 1200.0;

        throw new \RuntimeException(
            'Order payload ('.round($kg, 2).' kg) exceeds the largest vehicle limit ('.$limit.' kg). Split the order or arrange a larger vehicle.'
        );
    }
}
