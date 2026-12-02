<?php

namespace App\Enums;

enum ProductUnit: string
{
    case Litre = 'l';
    case Millilitre = 'ml';
    case Kilogram = 'kg';
    case Gram = 'g';
    case Piece = 'pcs';

    public function label(): string
    {
        return match ($this) {
            self::Litre => 'Litre (L)',
            self::Millilitre => 'Millilitre (ml)',
            self::Kilogram => 'Kilogram (Kg)',
            self::Gram => 'Gram (g)',
            self::Piece => 'Piece',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Litre => 'L',
            self::Millilitre => 'ml',
            self::Kilogram => 'Kg',
            self::Gram => 'g',
            self::Piece => 'pcs',
        };
    }
}
