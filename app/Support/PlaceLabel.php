<?php

namespace App\Support;

final class PlaceLabel
{
    public static function display(?string $name): string
    {
        return preg_replace('/\b(?:Thành phố|TP\.?)\s+Hồ Chí Minh\b/iu', 'TP Hồ Chí Minh', $name ?? '');
    }
}
