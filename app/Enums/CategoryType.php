<?php

namespace App\Enums;

enum CategoryType: string
{
    case A = 'a';
    case B = 'b';
    case C = 'c';

    public function label(): string
    {
        return match ($this) {
            self::A => 'A – Popular brands (lowest commission)',
            self::B => 'B – Mid brands',
            self::C => 'C – Local brands (higher commission)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::A => 'Type A',
            self::B => 'Type B',
            self::C => 'Type C',
        };
    }
}
