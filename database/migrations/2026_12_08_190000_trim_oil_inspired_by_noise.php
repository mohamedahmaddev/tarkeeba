<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The two supplier catalogs carried the shop's product-description paragraph
 * inside the "inspired_by" field for 69 oils, and the oil page printed it as
 * the original's name ("مستوحى من عطر ... وصف العطر"). This trims each of those
 * rows to the fragrance name the catalog actually gives, and leaves the field
 * empty where the catalog only had marketing prose (the oil's own name already
 * carries the product there).
 */
return new class extends Migration
{
    private array $fixed = [
            'ew-10019' => null,
            'ew-10055' => 'Flowerbomb',
            'ew-10060' => 'Bonbon',
            'ew-10324' => 'Very Sexy Now',
            'ew-10359' => 'La Vie Est Belle',
            'ew-10374' => 'Idole',
            'ew-10506' => 'Saffron Musk',
            'ew-10530' => 'Vanilla Musk',
            'ew-10534' => 'Lavender Musk',
            'ew-10546' => 'Khamrah - Lattafa Perfumes',
            'ew-12021' => 'Summer Discovery Box For Men',
            'ew-12042' => 'Summer Discovery Box For Women',
            'ew-12184' => 'Gentleman Society - Givenchy',
            'ew-12190' => null,
            'ew-12278' => null,
            'ew-12374' => 'Vanilla Lovers Box',
            'ew-12381' => 'Discovery Set- Spring',
            'ew-12832' => 'Yara Candy Lattafa',
            'ew-12841' => 'Yara Lattafa',
            'ew-12847' => null,
            'ew-13111' => null,
            'ew-13670' => 'Pacific Chill - Louis Vuitton',
            'ew-15993' => 'Allure Homme Sport - CHANEL',
            'ew-18958' => 'Autumn Discovery Set for Men',
            'ew-19042' => 'Autumn Discovery Set for Women',
            'ew-19247' => 'Khamrah Qahwa - Khamrah',
            'ew-19398' => 'Essential - Lacoste',
            'ew-19427' => 'Oriental Luxury Box',
            'ew-19673' => 'Smoking Hot By Kilian - Kilian',
            'ew-19945' => 'Khamrah Dukhan - Lattafa Perfumes',
            'ew-20062' => null,
            'ew-20155' => 'Passionfroudh - Fugazzi',
            'ew-20317' => 'Oud & Spice - Acqua di Parma',
            'ew-21525' => 'Ameer Al Oudh Intense Oud - Lattafa Perfumes',
            'ew-21531' => 'Khamrah Waha - Lattafa Perfumes',
            'ew-21623' => 'Oud Maracujá - Maison Crivelli',
            'ew-7577' => 'Dior Homme Parfum',
            'ew-7629' => 'Dior Homme Intense-2011',
            'ew-7635' => 'Dior Homme Sport-2017',
            'ew-7641' => 'Sauvage Dior',
            'ew-7656' => 'Sauvage Elixir Dior',
            'ew-7664' => 'Fahrenheit Dior',
            'ew-7676' => 'Fahrenheit Absolute - Dior',
            'ew-7700' => 'Hypnotic Poison Dior',
            'ew-7706' => 'Dior Addict',
            'ew-7803' => 'Egoiste Platinum - Chanel',
            'ew-7809' => 'Bleu De Chanel Eau de Parfum - CHANEL',
            'ew-7832' => 'Coco Mademoiselle',
            'ew-7896' => 'Sexy 212 for Woman',
            'ew-7930' => 'Burning Rose Carolina Herrera',
            'ew-7972' => null,
            'ew-8002' => null,
            'ew-8055' => 'Acqua di Gio Parfum - Giorgio Armani',
            'ew-8085' => 'Stronger With You Intensely',
            'ew-8097' => 'Stronger With You Tobacco',
            'ew-8479' => 'Gaultier Divine',
            'ew-8508' => null,
            'ew-8547' => null,
            'ew-8665' => null,
            'ew-8752' => null,
            'ew-8967' => null,
            'ew-9015' => 'Goddess Burberry',
            'ew-9065' => 'Blue Jeans - Versace',
            'ew-9250' => null,
            'ew-9305' => null,
            'ew-9450' => 'Pure Musc',
            'ew-9461' => 'Narciso Poudree',
            'ew-9511' => 'Roses Vanille',
            'ew-9601' => null,
    ];

    public function up(): void
    {
        foreach ($this->fixed as $slug => $value) {
            DB::table('oils')->where('slug', $slug)->update(['inspired_by' => $value]);
        }
    }

    public function down(): void
    {
        // Not reversible: the noise was never correct data.
    }
};
