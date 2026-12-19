<?php

namespace App\Support;

/**
 * Every display element the admin can turn on or off, in one place.
 *
 * Nothing visible is decided in a view: a view asks Settings whether a switch
 * is on, and the switch lives here with its default. Adding a new visible
 * element means adding it here, not editing a blade file.
 */
class SiteSwitches
{
    /**
     * @return array<string, array<string, array{label: string, default: bool}>>
     */
    public static function groups(): array
    {
        return [
            'صفحة التجار والمحلات' => [
                'traders_note' => ['label' => 'السطر اللي فوق: بعض السجلات من أدلة تجار وممكن تكون قديمة', 'default' => false],
                'traders_verified_badge' => ['label' => 'شيب «متحقق» على السجلات اللي اتأكدنا منها', 'default' => true],
                'traders_source_chip' => ['label' => 'شيب المصدر (من دليل عام / من كلام الجروب) مع لينك المنشور', 'default' => true],
                'traders_stocks' => ['label' => 'سطر «بيوفّر» اللي بيقول التاجر بيبيع إيه', 'default' => true],
                'traders_area' => ['label' => 'شيب المنطقة أو المحافظة', 'default' => true],
                'traders_description' => ['label' => 'النبذة القصيرة تحت اسم التاجر', 'default' => true],
            ],
            'أقسام الموقع' => [
                'section_traders' => ['label' => 'قسم التجار والمحلات (اللينك في القائمة والصفحة)', 'default' => true],
                'section_formulas' => ['label' => 'قسم التركيبات', 'default' => true],
                'section_houses' => ['label' => 'قسم بيوت العطور', 'default' => true],
                'section_tips' => ['label' => 'قسم النصائح', 'default' => true],
                'section_codes' => ['label' => 'قسم أكواد العطور', 'default' => true],
                'section_alcohols' => ['label' => 'قسم الكحول', 'default' => true],
                'section_oils' => ['label' => 'قسم الزيوت', 'default' => true],
                'section_directory' => ['label' => 'دليل الأقسام الجديد مع عدد الزيوت والتركيبات', 'default' => true],
                'section_sections' => ['label' => 'قسم الأقسام', 'default' => true],
                'section_tags' => ['label' => 'قسم الوسوم', 'default' => true],
                'section_people' => ['label' => 'قسم المساهمين', 'default' => true],
            ],
            'أزرار العضو' => [
                'community_retag' => ['label' => 'تعديل وسوم الأسئلة للأعضاء اللي وصلوا لـ١٠٠ نقطة سمعة', 'default' => true],
                'duplicate_ballots' => ['label' => 'تصويت الأعضاء على الأسئلة المكررة وإعادة فتحها', 'default' => true],
                'post_edit_suggestions' => ['label' => 'اقتراح تعديل على سؤال أو إجابة', 'default' => true],
                'post_edit_history' => ['label' => 'سجل تعديلات الأسئلة والإجابات', 'default' => true],
                'community_review' => ['label' => 'مراجعة المجتمع للأعضاء اللي وصلوا لـ١٠٠ نقطة سمعة', 'default' => true],
                'report_button' => ['label' => 'زر «فيه حاجة مش مظبوطة؟» في صفحة السؤال والإجابات', 'default' => true],
                'oil_description_form' => ['label' => 'زر «أضف وصف» على صفحة الزيت اللي وصفها لسه مش مكتوب', 'default' => true],
            ],
            'بلوكات نصية في الصفحات' => [
                'codes_numbers_note' => ['label' => 'تنبيه «الأكواد مش أرقام جرامات» في صفحة الأكواد وصفحة الكود', 'default' => true],
                'codes_source_note' => ['label' => 'سطرا المصدر والتحذير تحت تنبيه الأكواد', 'default' => true],
                'questions_safety_line' => ['label' => 'سطر تنبيه النسب فوق قايمة الأسئلة', 'default' => true],
                'questions_stats' => ['label' => 'أرقام الأسئلة والأجوبة في صفحة الأسئلة', 'default' => true],
                'oils_reference_scope' => ['label' => 'سطر «مدخل مرجعي مش دليل على السلامة» في صفحة الزيوت', 'default' => true],
                'oil_catalogue_sources' => ['label' => 'روابط مصادر الأسماء في صفحة الزيت أو التركيب', 'default' => true],
                'alcohol_safety_line' => ['label' => 'سطر تحذير المذيبات فوق قايمة الكحول', 'default' => true],
                'alcohol_guide' => ['label' => 'دليل «قبل ما تختار» في صفحة الكحول (الاستخدام والتخفيف والأمان)', 'default' => true],
                'home_stats' => ['label' => 'أرقام الموقع في الصفحة الرئيسية', 'default' => true],
                'house_kind_labels' => ['label' => 'شيب نوع البيت (بيت زيوت / شركة مركبات / محل / مورد)', 'default' => true],
            ],
        ];
    }

    /** @return array<string, array{label: string, default: bool}> */
    public static function all(): array
    {
        $flat = [];

        foreach (self::groups() as $switches) {
            $flat += $switches;
        }

        return $flat;
    }

    /** @return array<string, array{label: string, default: bool}> */
    public static function group(string $title): array
    {
        return self::groups()[$title] ?? [];
    }

    public static function default(string $key): bool
    {
        return self::all()[$key]['default'] ?? true;
    }
}
