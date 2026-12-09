<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\Formula;
use App\Models\Section;
use App\Models\Source;
use App\Models\User;
use App\Services\AggregateService;
use App\Services\BatchService;
use App\Services\ObservationService;
use App\Services\Slugger;
use Illuminate\Database\Seeder;

/**
 * The researched community rows. Every row keeps its source URL, its platform and region,
 * and is flagged as seeded so it never counts as a real member contribution.
 */
class CommunitySeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/community-formulas.json');

        if (! file_exists($path)) {
            return;
        }

        $rows = json_decode((string) file_get_contents($path), true) ?: [];
        $slugger = app(Slugger::class);
        $batches = app(BatchService::class);
        $observations = app(ObservationService::class);
        $aggregates = app(AggregateService::class);

        $section = Section::query()->where('slug', 'like', 'niche%')->first()
            ?? Section::query()->whereNull('parent_id')->first();

        $authors = [];

        foreach ($rows as $row) {
            $platform = trim((string) ($row['platform'] ?? 'مصدر عام'));
            $region = trim((string) ($row['who'] ?? ''));

            $key = mb_substr($platform.'|'.$region, 0, 60);
            $author = $authors[$key] ??= User::query()->firstOrCreate(
                ['username' => 'seeded_'.mb_substr(md5($key), 0, 10)],
                [
                    'name' => trim($platform.' · '.$region),
                    'email' => 'seeded_'.mb_substr(md5($key), 0, 10).'@example.invalid',
                    'password' => bcrypt(str()->random(32)),
                    'locale' => 'ar',
                    'is_seeded' => true,
                    'bio' => 'صف موثّق من بحث في منشورات عامة. مفيش اسم ولا حساب شخصي.',
                ],
            );

            $title = 'تجربة '.$this->shorten((string) ($row['oil'] ?? 'تركيبة'), 70).' — '.$this->shorten($platform, 40);

            $formula = Formula::query()->create([
                'slug' => $slugger->unique($title, Formula::class),
                'title' => $title,
                'author_id' => $author->id,
                'section_id' => $section?->id,
                'summary' => $this->shorten((string) ($row['result'] ?? ''), 300),
                'description' => null,
                'language' => 'ar',
                'status' => Formula::STATUS_PUBLISHED,
                'is_seeded' => true,
                'published_at' => now(),
            ]);

            $batch = $batches->create($formula, $author, [
                'label' => 'التركيبة كما وردت',
                'alcohol_type' => $this->clean($row['alcohol'] ?? null),
                'rest_days' => $this->days($row['rest'] ?? null),
                'is_seeded' => true,
            ], [
                ['role' => 'oil', 'name' => $this->clean($row['oil'] ?? null), 'amount_text' => $this->clean($row['oil_pct'] ?? null)],
                ['role' => 'alcohol', 'name' => $this->clean($row['alcohol'] ?? null), 'amount_text' => $this->clean($row['alcohol'] ?? null)],
                ['role' => 'additive', 'name' => $this->clean($row['additives'] ?? null), 'amount_text' => $this->clean($row['additives'] ?? null)],
            ], [
                ['key' => 'raw_oil_ratio', 'value' => $this->clean($row['oil_pct'] ?? null), 'group' => 'process'],
                ['key' => 'raw_rest', 'value' => $this->clean($row['rest'] ?? null), 'group' => 'process'],
                ['key' => 'source_platform', 'value' => $platform, 'group' => 'other'],
            ]);

            $observations->create($batch, $author, [
                'observed_at' => '2026-12-07',
                'verdict' => $this->clean($row['result'] ?? null),
                'is_seeded' => true,
            ]);

            if (! empty($row['url'])) {
                Source::query()->create([
                    'sourceable_type' => 'batch',
                    'sourceable_id' => $batch->id,
                    'url' => $row['url'],
                    'platform' => $platform,
                    'region' => $region,
                    'published_at' => $this->published($row),
                    'captured_at' => '2026-12-07',
                    'is_seeded' => true,
                ]);
            }

            $aggregates->refreshFormula($formula->refresh());
        }
    }

    private function clean(mixed $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '' || $value === '—' || $value === '-') {
            return null;
        }

        return mb_substr(str_replace(['**', '«', '»'], '', $value), 0, 200);
    }

    private function shorten(string $value, int $length): string
    {
        $value = trim(str_replace(['**', "\n"], ' ', $value));

        return mb_strlen($value) > $length ? mb_substr($value, 0, $length).'…' : $value;
    }

    private function days(?string $text): ?int
    {
        $text = (string) $text;

        if (str_contains($text, 'شهر')) {
            return 30;
        }
        if (str_contains($text, 'أسبوعين') || str_contains($text, 'اسبوعين')) {
            return 14;
        }
        if (str_contains($text, 'أسبوع') || str_contains($text, 'اسبوع')) {
            return 7;
        }
        if (preg_match('/(\d{1,3})\s*[-–]\s*(\d{1,3})/', $text, $m)) {
            return (int) $m[1];
        }
        if (preg_match('/(\d{1,3})/', $text, $m)) {
            return (int) $m[1];
        }

        return null;
    }

    private function published(array $row): ?string
    {
        $text = implode(' ', array_filter([$row['platform'] ?? '', $row['who'] ?? '', $row['result'] ?? '']));

        if (preg_match('/(20\d{2})/', $text, $m)) {
            return $m[1].'-01-01';
        }

        return null;
    }
}
