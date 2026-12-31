<?php

declare(strict_types=1);

namespace App\Service;

final class ByteSize
{
    private const array UNITS = ['B', 'kB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'];

    public static function format(int|float|null $bytes, int $precision = 1): string
    {
        if (null === $bytes) {
            return '';
        }

        $bytes = \max(0.0, (float) $bytes);
        $precision = \max(0, $precision);
        $unit = 0;

        while ($bytes >= 1024 && $unit < \count(self::UNITS) - 1) {
            $bytes /= 1024;
            ++$unit;
        }

        if (0 === $unit) {
            $precision = 0;
        }

        $value = \round($bytes, $precision);

        if ($value >= 1024 && $unit < \count(self::UNITS) - 1) {
            $value /= 1024;
            ++$unit;
        }

        $formatted = \number_format($value, $precision, '.', '');

        if ($precision > 0) {
            $formatted = \rtrim(\rtrim($formatted, '0'), '.');
        }

        return $formatted.' '.self::UNITS[$unit];
    }
}
