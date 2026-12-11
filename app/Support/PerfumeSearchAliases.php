<?php

namespace App\Support;

/** Search spellings only. These do not classify or rename catalogue rows. */
final class PerfumeSearchAliases
{
    private const NAMES = [
        'sauvage' => ['سوفاج', 'سافاج', 'سوفاج ديور'],
        'aventus' => ['افنتوس', 'افينتوس', 'أفينتس', 'افنتس'],
        'pink sugar' => ['بينك شوجر', 'بينك شوغر'],
        'black opium' => ['بلاك أوبيوم', 'بلاك اوبيم'],
        'baccarat rouge' => ['بكارات روج', 'بكرات روج', 'باكارا روج'],
        'imagination' => ['إيماجينيشن', 'إيماجيناشن', 'اماجينيشن', 'إماجينيشن'],
        'erba pura' => ['ايربابورا', 'ايربا بيورا', 'ايربا بورا'],
        'bleu de chanel' => ['بلو دي شانيل', 'بلو شانيل'],
        'oud wood' => ['عود وود', 'اود وود'],
        'jadore' => ['جادور', 'ج ادور'],
        'acqua di gio' => ['اكوا دي جيو', 'اكوا دى جى', 'اكوا ديجوه'],
    ];

    public static function latinIndex(?string ...$parts): string
    {
        $plain = SearchText::normalize(implode(' ', $parts));
        $latin = [];
        foreach (self::NAMES as $name => $spellings) {
            foreach ($spellings as $spelling) {
                if (str_contains(' '.$plain.' ', ' '.SearchText::normalize($spelling).' ')) {
                    $latin[] = $name;
                    break;
                }
            }
        }

        return implode(' ', array_unique($latin));
    }
}
