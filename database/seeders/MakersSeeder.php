<?php

namespace Database\Seeders;

use App\Models\Maker;
use Illuminate\Database\Seeder;

/**
 * On-the-ground perfume shops and raw-oil traders in the real markets.
 *
 * No online brands here: the section is people you can walk to. Every row
 * carries either a public source link or the «بترشيح من صاحب الموقع» label,
 * never an invented source.
 *
 * Sources:
 *  s = البنكنوت: دليل محلات العطور بالجملة في العتبة (تحديث أغسطس 2025)
 *  f = دليل شركات زيوت العطور في مصر (fragguide)
 *  o = بترشيح من صاحب الموقع
 */
class MakersSeeder extends Seeder
{
    public function run(): void
    {
        $banknote = ['label' => 'البنكنوت: دليل محلات العطور بالجملة في العتبة', 'url' => 'https://invest.albanknote.com/selling-wholesale-perfumes'];
        $fragguide = ['label' => 'دليل شركات زيوت العطور في مصر', 'url' => 'https://www.fragguide.com/2020/08/fragrance-companies-in-egypt-1.html'];
        $ownerPick = ['label' => 'بترشيح من صاحب الموقع', 'url' => null];

        $sourceFor = ['s' => $banknote, 'f' => $fragguide, 'o' => $ownerPick];

        $shops = [
            ['slug' => 'hamed-perfumes', 'name' => 'حامد للعطور', 'area_slug' => 'al-game3-al-ahmar', 'address' => 'شارع الجامع الأحمر', 'src' => 's'],
            ['slug' => 'momen', 'name' => 'المؤمن', 'area_slug' => 'el-attaba', 'address' => '5 درب عبد الخالق', 'src' => 's'],
            ['slug' => 'haramain', 'name' => 'عطور الحرمين', 'area_slug' => 'el-attaba', 'address' => '7 شارع البوسطة أمام جراج العتبة', 'src' => 's'],
            ['slug' => 'nasma', 'name' => 'نسمة', 'area_slug' => 'el-attaba', 'address' => 'درب عبد الخالق', 'src' => 's'],
            ['slug' => 'aqsa', 'name' => 'الأقصى لاستيراد العطور والزجاج', 'area_slug' => 'al-game3-al-ahmar', 'address' => '21 شارع الجامع الأحمر', 'src' => 's'],
            ['slug' => 'sehr-elmasa', 'name' => 'سحر الماسة', 'area_slug' => 'el-attaba', 'address' => '5 شارع البوسطة', 'src' => 's'],
            ['slug' => 'sultan-ala3tour', 'name' => 'سلطان العطور', 'area_slug' => 'al-game3-al-ahmar', 'address' => '5 شارع الجامع الأحمر', 'src' => 's'],
            ['slug' => 'original', 'name' => 'أورجينال', 'area_slug' => 'al-game3-al-ahmar', 'address' => 'شارع الجامع الأحمر، باب الشعرية', 'src' => 's'],
            ['slug' => 'center-makkah', 'name' => 'سنتر مكة', 'area_slug' => 'el-attaba', 'address' => 'عمارة 17 شارع بريموس، ميدان العتبة', 'src' => 's'],
            ['slug' => 'qasr-ala3tour', 'name' => 'قصر العطور', 'area_slug' => 'el-attaba', 'address' => '2 ممر الجوهري، الموسكي', 'src' => 's'],
            ['slug' => 'gawaker', 'name' => 'جواكر للعطور', 'area_slug' => 'el-azhar', 'address' => '28 شارع الأزهر، الموسكي', 'src' => 's'],
            ['slug' => 'halim', 'name' => 'حليم (حليم جروب)', 'area_slug' => 'al-game3-al-ahmar', 'address' => '4 شارع أبو النور، الجامع الأحمر', 'src' => 's'],
            ['slug' => 'haramain-sharifain', 'name' => 'عطور الحرمين الشريفين', 'area_slug' => 'el-attaba', 'address' => '5 حارة مكسر الخشب، غيط العدة، الموسكي', 'src' => 's'],
            ['slug' => 'elmansour', 'name' => 'المنصور', 'area_slug' => null, 'address' => 'شارع الجيش', 'src' => 's'],
            ['slug' => 'elqot', 'name' => 'القط', 'area_slug' => 'al-game3-al-ahmar', 'address' => '16 شارع الجامع الأحمر، الأزبكية', 'src' => 's'],
            ['slug' => 'karamesh', 'name' => 'كرامش', 'area_slug' => 'al-game3-al-ahmar', 'address' => 'حارة أبو النور، قسم العتبة', 'src' => 's'],
            ['slug' => 'kamboura', 'name' => 'كمبورة للعطور', 'area_slug' => 'al-game3-al-ahmar', 'address' => 'شارع أبو النور متفرع من الجامع الأحمر', 'src' => 's'],
            ['slug' => 'hamel-elmesk', 'name' => 'حامل المسك', 'area_slug' => 'el-attaba', 'address' => '4 شارع الجوهري، غيط العدة، عابدين', 'src' => 's'],
            ['slug' => 'elbeit-elmalki', 'name' => 'البيت الملكي للعطور', 'area_slug' => 'al-game3-al-ahmar', 'address' => '16 شارع الفواطية، الجامع الأحمر', 'src' => 's'],
            ['slug' => 'ard-elzaafaran', 'name' => 'أرض الزعفران للعطور والبخور', 'area_slug' => 'al-game3-al-ahmar', 'address' => '19 شارع الفواطية', 'src' => 's'],
            ['slug' => 'elqasr-elzahabi', 'name' => 'القصر الذهبي', 'area_slug' => 'el-attaba', 'address' => '7 شارع البوسطة', 'src' => 's'],
            ['slug' => 'engy', 'name' => 'إنجي للعطور', 'area_slug' => 'al-game3-al-ahmar', 'address' => 'شارع الجامع الأحمر خلف صيدناوي', 'src' => 's'],
            ['slug' => 'hinnawy', 'name' => 'سيد يوسف الحناوي', 'area_slug' => 'al-game3-al-ahmar', 'address' => '2 عطفة الصياد، شارع الجامع الأحمر', 'src' => 's'],
            ['slug' => 'matwaa', 'name' => 'شركة مطاوع للعطور', 'area_slug' => 'al-game3-al-ahmar', 'address' => '24 شارع الجامع الأحمر، باب الشعرية', 'src' => 's'],
            ['slug' => 'qasr-zaza', 'name' => 'قصر ظاظا للعطور', 'area_slug' => null, 'address' => '427 بورسعيد، قسم الجمالية', 'src' => 's'],
            ['slug' => 'shagarat-ala3tour', 'name' => 'شجرة العطور', 'area_slug' => null, 'address' => 'شارع كلوت بك', 'src' => 's'],
            ['slug' => 'elbakry', 'name' => 'البكري للعطور', 'area_slug' => 'al-game3-al-ahmar', 'address' => '22 شارع الجامع الأحمر', 'src' => 'f'],
            ['slug' => 'bahbah', 'name' => 'عطور بحبح', 'area_slug' => 'al-game3-al-ahmar', 'address' => 'شارع الجامع الأحمر', 'src' => 'f'],
            ['slug' => 'mawardi', 'name' => 'عطور الماوردي', 'area_slug' => 'el-azhar', 'address' => 'الأزهر', 'src' => 'f'],
            ['slug' => 'elsherkasy', 'name' => 'الشركسي', 'area_slug' => 'al-game3-al-ahmar', 'address' => 'الجامع الأحمر', 'src' => 'o'],
            ['slug' => 'shahenda', 'name' => 'شاهندة', 'area_slug' => 'al-game3-al-ahmar', 'address' => 'الجامع الأحمر', 'src' => 'o'],
            ['slug' => 'awra3', 'name' => 'أورع', 'area_slug' => 'al-game3-al-ahmar', 'address' => 'الجامع الأحمر', 'src' => 'o'],
        ];

        $slugs = [];

        foreach ($shops as $shop) {
            $source = $sourceFor[$shop['src']];
            unset($shop['src']);

            $shop['kind'] = 'shop';
            $shop['is_seeded'] = true;
            $shop['is_verified'] = false;
            $shop['sources'] = [$source];
            $shop['known_for'] = $source['url'] === null
                ? 'تاجر زيوت ومستلزمات عطور في السوق (بترشيح من صاحب الموقع).'
                : 'تاجر زيوت ومستلزمات عطور في السوق.';
            $shop['bio'] = $source['url'] === null
                ? "من المحلات اللي صاحب الموقع ذكرها بنفسه في السوق. لسه مفيش مصدر عام بنقدر نشاور عليه، فالسطر ده بترشيحه هو مش مصدر خارجي."
                : "محل من المحلات اللي بتبيع زيوت عطرية خام ومستلزمات تركيب العطور، ومذكور في دليل عام بعنوانه.";

            Maker::query()->updateOrCreate(['slug' => $shop['slug']], $shop);
            $slugs[] = $shop['slug'];
        }

        // The directory is on-the-ground only: drop the online brands that used
        // to live here, and any seeded row that is no longer on the list.
        Maker::query()->where('is_seeded', true)->whereNotIn('slug', $slugs)->delete();
    }
}
