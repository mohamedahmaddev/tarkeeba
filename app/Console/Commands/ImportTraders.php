<?php

namespace App\Console\Commands;

use App\Models\House;
use App\Services\Slugger;
use Illuminate\Console\Command;

/**
 * Import shops and raw-material suppliers the group talks about.
 *
 * Three rules are enforced rather than trusted to the file:
 *  - every record carries the post it came from, so the claim can be checked;
 *  - a record the harvester could not read without joining the group is refused,
 *    because we only publish what was actually public;
 *  - no phone numbers and no prices, since the site does not carry either.
 */
class ImportTraders extends Command
{
    protected $signature = 'traders:import {file : JSON file of trader records} {--dry-run} {--batch=traders}';

    protected $description = 'Import shops and raw-material suppliers from group posts, each with its post link';

    /** @var array<int, string> */
    private array $problems = [];

    private int $created = 0;

    private int $updated = 0;

    private int $unchanged = 0;

    private int $skipped = 0;

    public function handle(Slugger $slugger): int
    {
        $path = (string) $this->argument('file');

        if (! is_file($path)) {
            $this->error("No such file: {$path}");

            return self::FAILURE;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        $records = is_array($decoded) ? ($decoded['records'] ?? $decoded) : [];

        if (! is_array($records) || $records === []) {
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

            $existing = House::query()->where('source_url', $clean['source_url'])->first()
                ?? House::query()->where('name', $clean['name'])->first();

            if ($existing !== null) {
                $dirty = false;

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
     * @return array<string, string>|null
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
            $this->problems[] = "record {$index}: no https post link, so the claim cannot be checked";

            return null;
        }

        $kind = (string) ($record['kind'] ?? House::KIND_SUPPLIER);

        if (! in_array($kind, [House::KIND_SUPPLIER, House::KIND_SHOP], true)) {
            $this->problems[] = "record {$index}: kind «{$kind}» is neither a supplier nor a shop";

            return null;
        }

        $clean = [
            'name' => $name,
            'kind' => $kind,
            'source_url' => $sourceUrl,
        ];

        foreach (['area' => 80, 'stocks' => 200, 'description' => 1000] as $field => $limit) {
            $value = trim((string) ($record[$field] ?? ''));

            if ($value === '') {
                continue;
            }

            if (mb_strlen($value) > $limit) {
                $value = mb_substr($value, 0, $limit);
            }

            $reason = $this->commercialOrPhone($value);

            if ($reason !== null) {
                $this->problems[] = "record {$index}: {$field} carries {$reason}, so it was dropped";
                $this->skipped++;

                return null;
            }

            $clean[$field] = $value;
        }

        return $clean;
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
