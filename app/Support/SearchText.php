<?php

namespace App\Support;

/**
 * One way to compare Arabic words, used by every search box.
 *
 * People type the same word many ways: with or without hamza, with a final
 * ى or ي, with ة or ه, with tashkeel, with or without the leading «ال», and
 * sometimes with a letter missing or swapped. Everything is folded to one
 * plain form before it is compared, and a miss is retried with a small
 * edit-distance pass so a typo still finds the row.
 */
class SearchText
{
    private const LETTERS = [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ٲ' => 'ا', 'ٳ' => 'ا',
        'ى' => 'ي', 'ئ' => 'ي', 'ؤ' => 'و', 'ة' => 'ه',
        'ک' => 'ك', 'گ' => 'ك', 'ی' => 'ي', 'ہ' => 'ه', 'ﻻ' => 'لا',
    ];

    private const DIGITS = [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ];

    /** The plain form of a word or a whole name, ready for a LIKE compare. */
    public static function normalize(?string $value): string
    {
        $text = (string) $value;

        $text = strtr($text, self::DIGITS);
        $text = preg_replace('/[\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}\x{0640}\x{200C}\x{200D}]/u', '', $text);
        $text = strtr($text, self::LETTERS);
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);
        $text = trim(preg_replace('/\s+/u', ' ', (string) $text));

        return (string) $text;
    }

    /**
     * The words of a query, each also without a leading «ال», so «الشوجر»
     * matches «شوجر».
     *
     * @return array<int, string>
     */
    public static function terms(?string $value): array
    {
        $plain = self::normalize($value);

        if ($plain === '') {
            return [];
        }

        $out = [];

        foreach (explode(' ', $plain) as $word) {
            if ($word === '') {
                continue;
            }

            $out[$word] = true;

            if (mb_strlen($word) > 3 && str_starts_with($word, 'ال')) {
                $out[mb_substr($word, 2)] = true;
            }
        }

        return array_keys($out);
    }

    /** How many letters a word may be wrong by before it stops counting. */
    public static function tolerance(string $term): int
    {
        $length = mb_strlen($term);

        if ($length >= 7) {
            return 2;
        }

        if ($length >= 4) {
            return 1;
        }

        return 0;
    }

    /**
     * Score one query word against a normalized text. Higher is better, 0 is
     * no match at all.
     */
    public static function score(string $term, string $haystack): int
    {
        if ($term === '' || $haystack === '') {
            return 0;
        }

        if (str_contains($haystack, $term)) {
            return 100;
        }

        $tolerance = self::tolerance($term);

        if ($tolerance === 0) {
            return 0;
        }

        $best = 0;

        foreach (explode(' ', $haystack) as $word) {
            $distance = self::distance($term, $word);

            if ($distance > 0 && $distance <= $tolerance) {
                $best = max($best, 100 - ($distance * 20));
            }
        }

        return $best;
    }

    /**
     * Levenshtein counted in letters, not bytes: PHP's own function counts
     * bytes, so one Arabic letter would look like two edits.
     */
    public static function distance(string $a, string $b): int
    {
        $left = mb_str_split($a);
        $right = mb_str_split($b);

        $previous = range(0, count($right));

        foreach ($left as $i => $charA) {
            $current = [$i + 1];

            foreach ($right as $j => $charB) {
                $current[] = min(
                    $previous[$j + 1] + 1,
                    $current[$j] + 1,
                    $previous[$j] + ($charA === $charB ? 0 : 1)
                );
            }

            $previous = $current;
        }

        return (int) end($previous);
    }
}
