<?php

namespace App\Utils;

use Carbon\Carbon;

class FormatUtils
{
    public static function formatDateToBR($date, string $formatWithoutTime = 'd/m/Y', string $formatWithTime = 'd/m/Y H:i:s'): string
    {
        if ($date === null || $date === '') {
            return '';
        }

        $carbonDate = $date instanceof Carbon ? $date : Carbon::parse($date);
        $hasTime = $date instanceof Carbon
            ? $carbonDate->format('H:i:s') !== '00:00:00'
            : (is_string($date) && strpos($date, ':') !== false);

        return $hasTime ? $carbonDate->format($formatWithTime) : $carbonDate->format($formatWithoutTime);
    }

    public static function formatMoney(float $value): string
    {
        return 'R$ ' . number_format($value, 2, ',', '.');
    }

    public static function calculatePercentage(float $part, float $total): float
    {
        return $total > 0 ? ($part / $total) * 100 : 0;
    }

    public static function formatPercentage(float $percentage): string
    {
        return number_format($percentage, 1, ',', '.') . '%';
    }

    public static function calculateCommission(float $amount, float $commissionRate): float
    {
        return ($amount * $commissionRate) / 100;
    }

    public static function getMonthNamePT(int $month): string
    {
        $months = [
            1 => 'Janeiro',
            2 => 'Fevereiro',
            3 => 'Março',
            4 => 'Abril',
            5 => 'Maio',
            6 => 'Junho',
            7 => 'Julho',
            8 => 'Agosto',
            9 => 'Setembro',
            10 => 'Outubro',
            11 => 'Novembro',
            12 => 'Dezembro'
        ];
        return $months[$month] ?? '';
    }

    public static function formatWeekPeriod(string $startDate, string $endDate): string
    {
        $start = self::formatDateToBR($startDate);
        $end = self::formatDateToBR($endDate);
        return "{$start} à {$end}";
    }
}
