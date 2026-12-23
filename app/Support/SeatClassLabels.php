<?php

namespace App\Support;

class SeatClassLabels
{
    public const LABELS = [
        'Economy' => 'Phổ thông', 'PremiumEconomy' => 'Phổ thông đặc biệt', 'Business' => 'Thương gia',
        'Standard' => 'Ghế ngồi', 'Sleeper' => 'Giường nằm', 'Limousine' => 'Limousine',
        'SoftSeat' => 'Ghế mềm điều hòa', 'Sleeper4' => 'Giường nằm khoang 4', 'Sleeper6' => 'Giường nằm khoang 6',
    ];
    public static function label(string $value): string { return self::LABELS[$value] ?? $value; }
}
