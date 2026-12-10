<?php

namespace App\Support;

/**
 * The one place that decides whether a line of imported text carries a phone
 * number, a price or a supplier's contact line. The site publishes neither,
 * and imported wording is published as written, so this is the only gate.
 *
 * It holds the union of what the two importers used to check separately, so a
 * record that slipped past one of them is caught by both now.
 */
class PhonePriceGuard
{
    public const PHONE = 'a phone number';

    public const PRICE = 'a price';

    public const CONTACT = "a supplier's contact line";

    /**
     * The reason the text cannot be published, or null when it is clean.
     */
    public function find(string $text): ?string
    {
        // Numbers are written in Arabic-Indic digits too, so they are folded to
        // ASCII first; and a line break never joins two numbers into one.
        $ascii = strtr($text, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        // A date is a run of digits and hyphens too, so it comes out before the
        // number check, or every dated note would read as a phone number.
        $withoutDates = (string) preg_replace(
            ['#\b[0-9]{4}-[0-9]{2}-[0-9]{2}\b#', '#\b[0-9]{1,2}/[0-9]{1,2}/[0-9]{2,4}\b#'],
            ' ',
            $ascii,
        );

        // An Egyptian mobile written any way people write it, and any other
        // run of seven digits, which is a number nobody needs on the page.
        if (preg_match('/(?:\+?20|0) ?1[0125](?: ?[0-9]){8}/u', $withoutDates) === 1
            || preg_match('/\+?[0-9][0-9 \-]{6,}/u', $withoutDates) === 1) {
            return self::PHONE;
        }

        if (preg_match('/[0-9][0-9.,]*\s*(?:جنيه|ج\.?\s?م|جنية|EGP|ريال|درهم|دولار|USD|AED)/iu', $ascii) === 1
            || preg_match('/(?:جنيه|ج\.?\s?م|ريال|درهم|دولار)\s*[0-9]/iu', $ascii) === 1) {
            return self::PRICE;
        }

        // «تواصل» on its own is too common: a note that says there is no contact
        // data is not a contact line. Only an offer to be contacted counts.
        if (preg_match('/(?:واتس\s?اب|واتساب|للتواصل|لتواصل|التواصل|تواصل\s?مع|كلمني|كلموني|رقم تليفون|رقم الموبايل|مس(?:ؤ|ئ)و?ل مبيعات|مندوب)/u', $text) === 1) {
            return self::CONTACT;
        }

        return null;
    }

    public function allows(string $text): bool
    {
        return $this->find($text) === null;
    }
}
