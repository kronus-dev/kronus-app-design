<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * pt-PT formatting helpers used across the screens.
 */
class Format
{
    private const WEEKDAYS = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];

    private const MONTHS = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

    private const MONTHS_SHORT = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];

    /** Thin no-break space, the pt-PT thousands separator. */
    public const THOUSANDS = "\u{202F}";

    /** 1200 → "1 200", 2.5 → "2,5". */
    public static function number(float|int|string $value): string
    {
        $value = (float) $value;
        $decimals = fmod($value, 1.0) === 0.0 ? 0 : 2;
        $formatted = number_format($value, $decimals, ',', self::THOUSANDS);

        return $decimals ? rtrim(rtrim($formatted, '0'), ',') : $formatted;
    }

    /** "Sexta, 27 de novembro" */
    public static function longDate(CarbonInterface $date): string
    {
        return self::WEEKDAYS[$date->dayOfWeek].', '.$date->day.' de '.self::MONTHS[$date->month - 1];
    }

    /** "27 nov", or "27 nov 2025" outside the current year. */
    public static function shortDate(CarbonInterface $date): string
    {
        $text = $date->day.' '.self::MONTHS_SHORT[$date->month - 1];

        return $date->year === now()->year ? $text : $text.' '.$date->year;
    }

    /** "27 nov, 14:05" */
    public static function dateTime(CarbonInterface $date): string
    {
        return self::shortDate($date).', '.$date->format('H:i');
    }

    /** "Bom dia" / "Boa tarde" / "Boa noite" for the given time. */
    public static function greeting(CarbonInterface $time): string
    {
        return match (true) {
            $time->hour >= 6 && $time->hour < 12 => 'Bom dia',
            $time->hour >= 12 && $time->hour < 20 => 'Boa tarde',
            default => 'Boa noite',
        };
    }

    /** "1 material", "3 materiais" */
    public static function materials(int $count): string
    {
        return $count.' '.($count === 1 ? 'material' : 'materiais');
    }

    /** "1 pedido", "3 pedidos" */
    public static function orders(int $count): string
    {
        return $count.' '.($count === 1 ? 'pedido' : 'pedidos');
    }
}
