<?php

namespace App\Enums;

enum MaterialUnit: string
{
    case Kilogram = 'kg';
    case Metre = 'm';
    case Unit = 'un';
    case SquareMetre = 'm2';
    case CubicMetre = 'm3';
    case Litre = 'l';
    case Bags = 'bags';

    public function label(): string
    {
        return match ($this) {
            self::Kilogram => 'kg',
            self::Metre => 'm',
            self::Unit => 'un.',
            self::SquareMetre => 'm²',
            self::CubicMetre => 'm³',
            self::Litre => 'L',
            self::Bags => 'sacos',
        };
    }
}
