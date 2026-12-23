<?php

namespace App\Support;

/** Ảnh QR dạng PNG cho email; Gmail không hiện SVG. Không cần cài thêm gói hay extension GD. */
class QrPng
{
    public static function make(string $text, int $scale = 8, int $margin = 4): string
    {
        // Thư viện khai báo lớp toàn cục, không theo PSR-4.
        require_once __DIR__.'/vendor/qrcode.php';
        $qr = \QRCode::getMinimumQRCode($text, QR_ERROR_CORRECT_LEVEL_M);
        $count = $qr->getModuleCount();
        $size = ($count + 2 * $margin) * $scale;

        $rows = '';
        for ($y = -$margin; $y < $count + $margin; $y++) {
            $line = "\0";
            for ($x = -$margin; $x < $count + $margin; $x++) {
                $dark = $y >= 0 && $x >= 0 && $y < $count && $x < $count && $qr->isDark($y, $x);
                $line .= str_repeat($dark ? "\0" : "\xff", $scale);
            }
            $rows .= str_repeat($line, $scale);
        }

        // Ảnh xám 8 bit, một kênh.
        return "\x89PNG\r\n\x1a\n".self::chunk('IHDR', pack('NNCCCCC', $size, $size, 8, 0, 0, 0, 0))
            .self::chunk('IDAT', gzcompress($rows, 9)).self::chunk('IEND', '');
    }

    private static function chunk(string $type, string $data): string
    {
        return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
    }
}
