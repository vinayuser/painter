<?php

namespace App\Services;

use App\Enums\DeliveryVehicle;
use App\Enums\ProductUnit;
use App\Models\DeliveryVehicleRate;
use App\Models\Product;
use Illuminate\Support\Collection;

class DeliveryPricingService
{
    /**
     * Weight of one pack in kg.
     * Prefer product.weight_kg; otherwise estimate from pack_size + unit
     * (paint: 1 L ≈ 1 kg; bags: use Kg/g).
     */
    public function packWeightKg(Product $product, ?\App\Models\ProductVariant $variant = null): float
    {
        $weight = $variant?->weight_kg ?? $product->weight_kg;
        if ($weight !== null && (float) $weight > 0) {
            return (float) $weight;
        }

        $size = (float) ($variant?->pack_size ?? $product->pack_size ?? 0);
        $unit = $variant?->unit ?? $product->unit;
        $unit = $unit instanceof ProductUnit ? $unit : ProductUnit::tryFrom((string) $unit);
        $name = $variant?->label ?? $product->name;

        if ($size <= 0 || ! $unit instanceof ProductUnit) {
            throw new \RuntimeException(
                "\"{$name}\" has no pack size/unit or weight. Set pack size or weight (kg) before checkout."
            );
        }

        return match ($unit) {
            ProductUnit::Kilogram => $size,
            ProductUnit::Gram => $size / 1000,
            ProductUnit::Litre => $size,
            ProductUnit::Millilitre => $size / 1000,
            ProductUnit::Piece => $size > 0 ? $size : 1.0,
        };
    }

    public function lineWeightKg(Product $product, int $quantity, ?\App\Models\ProductVariant $variant = null): float
    {
        return round($this->packWeightKg($product, $variant) * max(0, $quantity), 3);
    }

    /**
     * @param  Collection<int, object>  $lines  Each item: product + quantity (cart items or similar)
     * @return array{
     *     payload_kg: float,
     *     vehicle: DeliveryVehicle,
     *     vehicle_value: string,
     *     vehicle_label: string,
     *     load_guide: string,
     *     delivery_charge: float,
     *     collect_on_delivery: bool,
     *     note: string,
     * }
     */
    public function quoteForLines(Collection $lines): array
    {
        $payloadKg = 0.0;

        foreach ($lines as $line) {
            $product = $line->product ?? null;
            $qty = (int) ($line->quantity ?? 0);

            if (! $product instanceof Product || $qty < 1) {
                continue;
            }

            $payloadKg += $this->lineWeightKg($product, $qty, $line->variant ?? null);
        }

        $payloadKg = round($payloadKg, 3);

        if ($payloadKg <= 0) {
            throw new \RuntimeException('Unable to estimate delivery payload. Check product pack size / weight.');
        }

        $vehicle = DeliveryVehicle::forPayloadKg($payloadKg);
        $charge = $vehicle->flatFee();

        return [
            'payload_kg' => $payloadKg,
            'vehicle' => $vehicle,
            'vehicle_value' => $vehicle->value,
            'vehicle_label' => $vehicle->label(),
            'load_guide' => $vehicle->loadGuide(),
            'delivery_charge' => $charge,
            'collect_on_delivery' => true,
            'note' => 'Pay ₹'.number_format($charge, 0).' delivery charge in cash when the order is delivered (based on load ~'
                .rtrim(rtrim(number_format($payloadKg, 2, '.', ''), '0'), '.').' kg · '.$vehicle->label().').',
        ];
    }

    /**
     * @return list<array{value: string, label: string, fee: float, range: string, load_guide: string}>
     */
    public function tierTable(): array
    {
        return DeliveryVehicleRate::cachedActive()
            ->values()
            ->map(fn (DeliveryVehicleRate $rate) => [
                'value' => $rate->vehicle_type->value,
                'label' => $rate->label,
                'fee' => (float) $rate->flat_fee,
                'range' => $rate->rangeLabel(),
                'load_guide' => $rate->load_guide,
            ])
            ->all();
    }
}
