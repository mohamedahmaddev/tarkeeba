<?php

namespace App\Console\Commands;

use App\Models\House;
use App\Services\Slugger;
use Illuminate\Console\Command;

/**
 * Import shops and raw-material suppliers, either from a group batch or from
 * a harvest of public web listings (JSON or CSV).
 *
 * Four rules are enforced rather than trusted to the file:
 *  - every record carries the link it came from, so the claim can be checked;
 *  - a record the harvester could not read without joining the group is refused;
 *  - no phone numbers and no prices, since the site does not carry either;
 *  - a record is only published when it was seen live or has its own website.
 *    Directory names and addresses are stored unverified for the admin, never
 *    put on the public page, so nobody drives to a shop that closed.
 */
class ImportTraders extends Command
{
    protected $signature = 'traders:import {file : JSON or CSV file of trader records} {--dry-run} {--batch=traders}';

    protected $description = 'Import shops and raw-material suppliers, each with the link it came from';

    /**
     * Domains the traders directory lists that no longer answer. A dead site
     * is dropped rather than published, and it no longer counts as proof that
     * the record is live. Checked with curl on 10 Dec 2026.
     *
     * @var array<int, string>
     */
    private const DEAD_WEBSITES = [
        'shamperfeme.com',
        'hashem-brothers.com',
    ];

    /** @var array<int, string> */
    private array $problems = [];

    private int $created = 0;

    private int $updated = 0;

    private int $unchanged = 0;

    private int $skipped = 0;

    private int $published = 0;

    private int $unverified = 0;

    public function handle(Slugger $slugger): int
    {
        $path = (string) $this->argument('file');

        if (! is_file($path)) {
            $this->error("No such file: {$path}");

            return self::FAILURE;
        }

        $records = $this->load($path);

        if ($records === []) {
            $this->error('No records in the file.');

            return self::FAILURE;
        }

        $dry = (bool) $this->option('dry-run');

        foreach ($records as $index => $record) {
            $clean = $this->clean($record, (int) $index);

            if ($clean === null) {
                $this->skipped++;

                continue;
            }

            $clean['is_verified'] ? $this->published++ : $this->unverified++;

            // A directory page lists many shops under one link, so the name is
            // the identity and the link is only the evidence.
            $existing = House::query()
                ->where('name', $clean['name'])
                ->when(! empty($clean['area']), fn ($query) => $query->where(
                    fn ($inner) => $inner->where('area', $clean['area'])->orWhereNull('area')
                ))
                ->first();

            if ($existing !== null) {
                $dirty = false;

                if (! empty($clean['_clear_website']) && $existing->website !== null) {
                    $existing->website = null;
                    $dirty = true;
                }

                unset($clean['_clear_website']);

                foreach ($clean as $field => $value) {
                    if ($value !== null && $existing->{$field} !== $value) {
                        $existing->{$field} = $value;
                        $dirty = true;
                    }
                }

                if (! $dirty) {
                    $this->unchanged++;

                    continue;
                }

                if (! $dry) {
                    $existing->save();
                }

                $this->updated++;

                continue;
            }

            unset($clean['_clear_website']);

            if (! $dry) {
                House::query()->create($clean + ['slug' => $slugger->unique($clean['name'], House::class)]);
            }

            $this->created++;
        }

        $this->line($dry ? 'Dry run, nothing written.' : 'Import finished.');
        $this->table(['', 'count'], [
            ['traders created', $this->created],
            ['traders updated', $this->updated],
            ['traders unchanged', $this->unchanged],
            ['traders skipped', $this->skipped],
            ['published (live or own website)', $this->published],
            ['kept unverified for the admin', $this->unverified],
        ]);

        foreach (array_slice($this->problems, 0, 10) as $problem) {
            $this->warn($problem);
        }

        if (count($this->problems) > 10) {
            $this->warn(sprintf('... and %d more problems', count($this->problems) - 10));
        }

        return self::SUCCESS;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function load(string $path): array
    {
        if (str_ends_with(mb_strtolower($path), '.csv')) {
            return $this->loadCsv($path);
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? ($decoded['records'] ?? $decoded) : [];
    }

    /**
     * The harvest writes Arabic headers, so the columns are mapped by name.
     *
     * @return array<int, array<string, mixed>>
     */
    private function loadCsv(string $path): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return [];
        }

        $header = fgetcsv($handle);

        if ($header === false) {
            fclose($handle);

            return [];
        }

        // The harvest writes a UTF-8 BOM before the first header cell.
        $header = array_map(fn ($cell) => trim(str_replace("\u{FEFF}", '', (string) $cell)), $header);

        $columns = [
            'الاسم' => 'name',
            'النوع' => 'kind',
            'بيبيع إيه' => 'stocks',
            'المنطقة/المحافظة' => 'area',
            'العنوان' => 'address',
            'موقع' => 'website',
            'لينك المصدر' => 'source_url',
            'نوع المصدر' => 'source_label',
            'التحقق' => 'verification',
            'ملاحظات' => 'notes',
        ];

        $records = [];

        while (($row = fgetcsv($handle)) !== false) {
            $record = [];

            foreach ($header as $position => $title) {
                $key = $columns[$title] ?? null;

                if ($key !== null) {
                    $record[$key] = trim((string) ($row[$position] ?? ''));
                }
            }

            $records[] = $record;
        }

        fclose($handle);

        return $records;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function clean(mixed $record, int $index): ?array
    {
        if (! is_array($record)) {
            $this->problems[] = "record {$index}: not an object";

            return null;
        }

        if (array_key_exists('readable_without_joining', $record) && $record['readable_without_joining'] === false) {
            $this->problems[] = "record {$index}: the post was not readable without joining the group, so it was left out";

            return null;
        }

        $name = trim((string) ($record['name'] ?? ''));

        if (mb_strlen($name) < 2 || mb_strlen($name) > 90) {
            $this->problems[] = "record {$index}: the name must be 2 to 90 characters";

            return null;
        }

        $sourceUrl = trim((string) ($record['source_url'] ?? ''));

        if (! preg_match('#^https://#i', $sourceUrl)) {
            $this->problems[] = "record {$index}: no https source link, so the claim cannot be checked";

            return null;
        }

        $kind = $this->kindOf((string) ($record['kind'] ?? ''));

        if ($kind === null) {
            $this->problems[] = "record {$index}: the kind «{$record['kind']}» is neither a supplier nor a shop";

            return null;
        }

        $website = trim((string) ($record['website'] ?? ''));
        $verification = mb_strtolower(trim((string) ($record['verification'] ?? '')));

        $clearWebsite = false;

        foreach (self::DEAD_WEBSITES as $dead) {
            if ($website !== '' && str_contains($website, $dead)) {
                $this->problems[] = "record {$index}: {$dead} no longer answers, so its website was dropped";
                $website = '';
                $clearWebsite = true;
            }
        }

        $clean = [
            'name' => $name,
            'kind' => $kind,
            'source_url' => $sourceUrl,
            'source_kind' => House::SOURCE_WEB,
            'is_verified' => $verification === 'live' || $website !== '',
        ];

        if ($website !== '') {
            $clean['website'] = $website;
        }

        if ($clearWebsite) {
            $clean['_clear_website'] = true;
        }

        $fields = [
            'area' => 80,
            'address' => 255,
            'stocks' => 200,
            'description' => 1000,
            'source_note' => 255,
        ];

        foreach ($fields as $field => $limit) {
            $value = trim((string) ($record[$field] ?? ''));

            if ($value === '' && $field === 'source_note') {
                $value = trim((string) ($record['source_label'] ?? '').' — '.trim((string) ($record['notes'] ?? '')));
                $value = trim($value, " —-");
            }

            if ($value === '') {
                continue;
            }

            if (mb_strlen($value) > $limit) {
                $value = mb_substr($value, 0, $limit);
            }

            $reason = $this->commercialOrPhone($value);

            if ($reason !== null) {
                $this->problems[] = "record {$index}: {$field} carries {$reason}, so the record was left out";

                return null;
            }

            $clean[$field] = $value;
        }

        return $clean;
    }

    private function kindOf(string $kind): ?string
    {
        $kind = trim($kind);

        if (in_array($kind, [House::KIND_SUPPLIER, House::KIND_SHOP], true)) {
            return $kind;
        }

        if ($kind === '') {
            return null;
        }

        if (str_contains($kind, 'مورد') || str_contains($kind, 'خام')) {
            return House::KIND_SUPPLIER;
        }

        if (str_contains($kind, 'محل') || str_contains($kind, 'تاجر') || str_contains($kind, 'متجر')) {
            return House::KIND_SHOP;
        }

        return null;
    }

    private function commercialOrPhone(string $text): ?string
    {
        if (preg_match('/\+?\d[\d\s\-]{6,}/u', $text) === 1) {
            return 'a phone number';
        }

        if (preg_match('/\d+\s*(جنيه|ج\.م|ريال|درهم|دولار|EGP|USD|AED)/iu', $text) === 1) {
            return 'a price';
        }

        return null;
    }
}
