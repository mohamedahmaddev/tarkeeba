<?php

namespace App\Import\Qa;

/**
 * The two small text questions the import asks: is this Arabic, and is it only
 * numbers (a group answer is sometimes just «25%»).
 */
class Text
{
    public static function isArabic(string $text): bool
    {
        return preg_match('/\p{Arabic}/u', $text) === 1;
    }

    public static function isNumericOnly(string $text): bool
    {
        return preg_match('/^[\p{N}\s%.,،٫٪]+$/u', $text) === 1;
    }
}
