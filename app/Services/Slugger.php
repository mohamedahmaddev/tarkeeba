<?php

namespace App\Services;

use Illuminate\Support\Str;

class Slugger
{
    private const ARABIC = [
        'ا' => 'a', 'أ' => 'a', 'إ' => 'e', 'آ' => 'aa', 'ب' => 'b', 'ت' => 't', 'ث' => 'th',
        'ج' => 'g', 'ح' => 'h', 'خ' => 'kh', 'د' => 'd', 'ذ' => 'z', 'ر' => 'r', 'ز' => 'z',
        'س' => 's', 'ش' => 'sh', 'ص' => 's', 'ض' => 'd', 'ط' => 't', 'ظ' => 'z', 'ع' => 'a',
        'غ' => 'gh', 'ف' => 'f', 'ق' => 'q', 'ك' => 'k', 'ل' => 'l', 'م' => 'm', 'ن' => 'n',
        'ه' => 'h', 'و' => 'w', 'ي' => 'y', 'ى' => 'a', 'ة' => 'a', 'ء' => '', 'ئ' => 'e',
        'ؤ' => 'o', 'لا' => 'la', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ];

    /**
     * Build a URL-safe slug that is unique inside the given model table.
     */
    public function unique(string $value, string $modelClass, ?int $ignoreId = null): string
    {
        $base = $this->base($value);
        $slug = $base;
        $suffix = 1;

        while ($this->exists($slug, $modelClass, $ignoreId)) {
            $suffix++;
            $slug = $base.'-'.$suffix;
        }

        return $slug;
    }

    public function base(string $value): string
    {
        $latin = strtr(trim($value), self::ARABIC);
        $slug = Str::slug($latin);

        if ($slug === '') {
            $slug = 'item-'.Str::lower(Str::random(6));
        }

        return Str::limit($slug, 70, '');
    }

    private function exists(string $slug, string $modelClass, ?int $ignoreId): bool
    {
        $query = $modelClass::query()->where('slug', $slug);

        if ($ignoreId) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }
}
