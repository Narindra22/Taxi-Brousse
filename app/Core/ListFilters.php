<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;

final class ListFilters
{
    public static function text(mixed $value, int $maxLength = 100): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        $text = trim((string) $value);
        if (function_exists('mb_substr')) {
            return mb_substr($text, 0, $maxLength, 'UTF-8');
        }
        if (function_exists('iconv_substr')) {
            $limitedText = iconv_substr($text, 0, $maxLength, 'UTF-8');
            if ($limitedText !== false) {
                return $limitedText;
            }
        }

        return substr($text, 0, $maxLength);
    }

    /** @param list<string> $allowed */
    public static function choice(mixed $value, array $allowed, string $default): string
    {
        $candidate = is_scalar($value) ? (string) $value : '';

        return in_array($candidate, $allowed, true) ? $candidate : $default;
    }

    public static function date(mixed $value): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        $candidate = (string) $value;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $candidate);
        $errors = DateTimeImmutable::getLastErrors();

        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return '';
        }

        return $date->format('Y-m-d') === $candidate ? $candidate : '';
    }

    public static function positiveInt(mixed $value): int
    {
        $integer = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $integer === false ? 0 : $integer;
    }
}
