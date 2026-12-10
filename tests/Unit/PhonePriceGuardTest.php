<?php

namespace Tests\Unit;

use App\Support\PhonePriceGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhonePriceGuardTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function blocked(): array
    {
        return [
            'egyptian mobile, no spaces' => ['01012345678 كلمني', PhonePriceGuard::PHONE],
            'egyptian mobile, spaced' => ['0100 123 4567', PhonePriceGuard::PHONE],
            'mobile with country code' => ['+20 100 123 4567', PhonePriceGuard::PHONE],
            'any seven digit run' => ['تليفون 1234567', PhonePriceGuard::PHONE],
            'digits with hyphens' => ['010-1234567', PhonePriceGuard::PHONE],
            'price after the number' => ['الكيلو 250 جنيه', PhonePriceGuard::PRICE],
            'price before the number' => ['جنيه 250 للكيلو', PhonePriceGuard::PRICE],
            'price in egp' => ['250 EGP', PhonePriceGuard::PRICE],
            'price in dollars' => ['50 دولار', PhonePriceGuard::PRICE],
            'abbreviated pound' => ['120 ج.م', PhonePriceGuard::PRICE],
            'whatsapp line' => ['كلمني على واتساب', PhonePriceGuard::CONTACT],
            'contact line' => ['رقم الموبايل موجود في البيو', PhonePriceGuard::CONTACT],
            'sales rep line' => ['مسؤول مبيعات للمحلات', PhonePriceGuard::CONTACT],
            'an offer to be contacted' => ['للتواصل عبر الرسايل', PhonePriceGuard::CONTACT],
            'a sales rep line written with a typo' => ['مع حضرتك محمد احمد مسؤل مبيعات شركه بيوكيم لتواصل', PhonePriceGuard::CONTACT],
            'a phone in arabic-indic digits' => ['٠١٠١٢٣٤٥٦٧٨', PhonePriceGuard::PHONE],
            'a date and a phone together' => ['اتصل يوم 2026-01-18 على 01012345678', PhonePriceGuard::PHONE],
        ];
    }

    #[DataProvider('blocked')]
    public function test_it_names_what_the_text_carries(string $text, string $reason): void
    {
        $this->assertSame($reason, (new PhonePriceGuard)->find($text));
        $this->assertFalse((new PhonePriceGuard)->allows($text));
    }

    /** @return array<string, array{string}> */
    public static function clean(): array
    {
        return [
            'a small count' => ['بيبيع 3 أنواع زيوت'],
            'a product count' => ['زيوت عطرية خام — 169 منتج'],
            'a street number' => ['4 شارع الجوهري، غيط العدة، عابدين'],
            'a house number' => ['427 بورسعيد، قسم الجمالية'],
            'a ratio' => ['20% زيت و 80% كحول'],
            'a date' => ['اتجربت في 2026-01-18'],
            'a code in arabic-indic digits' => ['هات دوبل سيجار شركه جولدن مان كود ١٨٢٠'],
            'a numbered list across lines' => ["٧- محل الشركسي\n٨- محل الماسه"],
            'a note saying there is no contact data' => ['الاسم والعدد من فلتر السوق النهاردة؛ مفيش عنوان ولا بيانات تواصل'],
        ];
    }

    #[DataProvider('clean')]
    public function test_it_lets_ordinary_text_through(string $text): void
    {
        $this->assertNull((new PhonePriceGuard)->find($text));
        $this->assertTrue((new PhonePriceGuard)->allows($text));
    }
}
