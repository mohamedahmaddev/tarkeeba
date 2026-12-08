<?php

namespace App\Support;

/**
 * Arabic material names mapped to the English words used in the reference
 * catalogue, so a maker searching in Arabic reaches the English-named rows.
 * Only search terms live here: nothing in this file is shown as a translation
 * of a catalogue entry.
 */
class OilAliases
{
    /**
     * @var array<string, array<int, string>>
     */
    private const MAP = [
        'عود' => ['oud', 'oudh', 'agarwood', 'aloe wood'],
        'ياسمين' => ['jasmine'],
        'ورد' => ['rose'],
        'ورد طائفي' => ['taif rose'],
        'مسك' => ['musk', 'misk'],
        'صندل' => ['sandalwood', 'santal'],
        'خشب الصندل' => ['sandalwood'],
        'لافندر' => ['lavender'],
        'خزامى' => ['lavender'],
        'برغموت' => ['bergamot'],
        'ليمون' => ['lemon'],
        'ليمون أخضر' => ['lime'],
        'برتقال' => ['orange'],
        'يوسفي' => ['mandarin', 'tangerine'],
        'ماندرين' => ['mandarin'],
        'جريب فروت' => ['grapefruit'],
        'نيرولي' => ['neroli'],
        'بيتيجرين' => ['petitgrain'],
        'باتشولي' => ['patchouli'],
        'فيتيفر' => ['vetiver'],
        'نجيل الهند' => ['vetiver'],
        'أرز' => ['cedar'],
        'خشب الأرز' => ['cedar'],
        'لبان' => ['frankincense', 'olibanum'],
        'لبان دكر' => ['frankincense'],
        'مر' => ['myrrh'],
        'بنزوين' => ['benzoin'],
        'جاوي' => ['benzoin'],
        'لابدانوم' => ['labdanum'],
        'عنبر' => ['ambergris', 'amber'],
        'زعفران' => ['saffron'],
        'قرنفل' => ['clove'],
        'قرفة' => ['cinnamon'],
        'كاسيا' => ['cassia'],
        'هيل' => ['cardamom'],
        'حبهان' => ['cardamom'],
        'جوزة الطيب' => ['nutmeg', 'mace'],
        'فلفل' => ['pepper'],
        'فلفل أسود' => ['black pepper'],
        'فلفل وردي' => ['pink pepper'],
        'كمون' => ['cumin'],
        'كزبرة' => ['coriander'],
        'زنجبيل' => ['ginger'],
        'يانسون' => ['anise'],
        'شمر' => ['fennel'],
        'كراوية' => ['caraway'],
        'كرفس' => ['celery'],
        'فانيليا' => ['vanilla'],
        'تونكا' => ['tonka'],
        'كاكاو' => ['cocoa'],
        'قهوة' => ['coffee'],
        'بن' => ['coffee'],
        'عسل' => ['honey'],
        'خوخ' => ['peach'],
        'مشمش' => ['apricot'],
        'تفاح' => ['apple'],
        'كمثرى' => ['pear'],
        'فراولة' => ['strawberry'],
        'توت' => ['berry', 'blackcurrant', 'raspberry'],
        'عنب' => ['grape'],
        'تين' => ['fig'],
        'أناناس' => ['pineapple'],
        'موز' => ['banana'],
        'بطيخ' => ['melon', 'watermelon'],
        'جوز الهند' => ['coconut'],
        'لوز' => ['almond'],
        'بندق' => ['hazelnut'],
        'فستق' => ['pistachio'],
        'جوز' => ['walnut'],
        'حليب' => ['milk'],
        'زبدة' => ['butter'],
        'كراميل' => ['caramel'],
        'شوكولاتة' => ['chocolate'],
        'نعناع' => ['mint'],
        'ريحان' => ['basil'],
        'حبق' => ['basil'],
        'إكليل الجبل' => ['rosemary'],
        'روزماري' => ['rosemary'],
        'مريمية' => ['sage'],
        'سالفيا' => ['sage'],
        'زعتر' => ['thyme'],
        'أوريغانو' => ['oregano'],
        'شاي' => ['tea'],
        'تبغ' => ['tobacco'],
        'جلد' => ['leather'],
        'حيواني' => ['animalic', 'civet', 'castoreum'],
        'زباد' => ['civet'],
        'قندس' => ['castoreum'],
        'طحلب' => ['moss', 'oakmoss', 'treemoss'],
        'طحلب البلوط' => ['oakmoss'],
        'جالبانوم' => ['galbanum'],
        'صنوبر' => ['pine'],
        'تنوب' => ['fir'],
        'عرعر' => ['juniper'],
        'سرو' => ['cypress'],
        'جواياك' => ['guaiac'],
        'جيرانيوم' => ['geranium'],
        'عطر الغزال' => ['geranium'],
        'بنفسج' => ['violet'],
        'سوسن' => ['iris', 'orris'],
        'إيريس' => ['iris'],
        'زنبق' => ['lily'],
        'زنبق الوادي' => ['muguet', 'lily of the valley'],
        'توبروز' => ['tuberose'],
        'غاردينيا' => ['gardenia'],
        'ماغنوليا' => ['magnolia'],
        'زهر البرتقال' => ['orange blossom'],
        'زهر الليمون' => ['lemon blossom'],
        'يلانج' => ['ylang'],
        'بابونج' => ['chamomile'],
        'هيليوتروب' => ['heliotrope'],
        'ليلك' => ['lilac'],
        'ميموزا' => ['mimosa'],
        'أوزمانثوس' => ['osmanthus'],
        'نرجس' => ['narcissus'],
        'زنبق الزهور' => ['hyacinth'],
        'فريزيا' => ['freesia'],
        'بيوني' => ['peony'],
        'قش' => ['hay'],
        'تبن' => ['hay'],
        'خشبي' => ['wood', 'woody'],
        'ترابي' => ['earthy'],
        'بحري' => ['marine', 'aquatic'],
        'أوزون' => ['ozone', 'ozonic'],
        'مسك أبيض' => ['white musk'],
    ];

    /**
     * English catalogue words to search for as well, for an Arabic query.
     *
     * @return array<int, string>
     */
    /**
     * The English words for the Arabic material names inside a catalogue row,
     * so a search typed in Latin letters reaches a row named in Arabic.
     *
     * @return array<int, string>
     */
    public static function latinTerms(?string $text): array
    {
        $plain = SearchText::normalize($text);

        if ($plain === '') {
            return [];
        }

        $terms = [];

        foreach (self::MAP as $arabic => $english) {
            if (str_contains($plain, SearchText::normalize($arabic))) {
                foreach ($english as $word) {
                    $terms[] = $word;
                }
            }
        }

        return array_values(array_unique($terms));
    }

    public static function expand(string $term): array
    {
        $term = trim(mb_strtolower($term));

        if ($term === '') {
            return [];
        }

        $words = preg_split('/[\s\x{060C}\x{061B}\x{061F}،,.;:!?\-]+/u', $term, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $terms = [];

        foreach (self::MAP as $arabic => $english) {
            $hit = str_contains($arabic, ' ')
                ? mb_strpos($term, $arabic) !== false
                : (in_array($arabic, $words, true) || (mb_strlen($arabic) >= 4 && mb_strpos($term, $arabic) !== false));

            // A few typed letters are enough: "نعن" should already find mint.
            if (! $hit) {
                foreach ($words as $word) {
                    if (mb_strlen($word) >= 2 && mb_strpos($arabic, $word) === 0) {
                        $hit = true;
                        break;
                    }
                }
            }

            if (! $hit) {
                continue;
            }

            foreach ($english as $word) {
                $terms[] = $word;
            }
        }

        return array_values(array_unique($terms));
    }
}
