<?php

declare(strict_types=1);

namespace App\Core;

final class Text
{
    public static function length(string $value): int
    {
        if (function_exists('iconv')) {
            $utf16 = iconv('UTF-8', 'UTF-16LE', $value);
            if ($utf16 !== false) {
                return intdiv(strlen($utf16), 2);
            }
        }

        $length = preg_match_all('/./us', $value);
        $supplementaryCharacters = preg_match_all('/[\x{10000}-\x{10FFFF}]/u', $value);

        if ($length === false || $supplementaryCharacters === false) {
            return strlen($value);
        }

        return $length + $supplementaryCharacters;
    }
}
