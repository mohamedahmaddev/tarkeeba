<?php

namespace Tests\Feature;

use App\Models\Oil;
use Database\Seeders\CloneOriginalsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The clone rows whose name states the original: the seeder names the
 * original, writes the one honest line, and leaves written descriptions alone.
 */
class CloneOriginalsSeederTest extends TestCase
{
    use RefreshDatabase;

    private function oil(string $slug, ?string $description): Oil
    {
        return Oil::query()->create([
            'slug' => $slug,
            'name' => 'جواكر '.$slug,
            'name_en' => 'Clone '.$slug,
            'description' => $description,
            'is_published' => true,
            'kind' => 'clone',
        ]);
    }

    public function test_it_names_the_original_and_writes_the_line(): void
    {
        $blank = $this->oil('hamed-994', null);

        $this->seed(CloneOriginalsSeeder::class);

        $blank->refresh();
        $this->assertSame('Pink Sugar – Aquolina', $blank->inspired_by);
        $this->assertStringContainsString('Pink Sugar – Aquolina', (string) $blank->description);
        $this->assertStringContainsString('مش النسخة الأصلية', (string) $blank->description);
    }

    public function test_it_does_not_overwrite_a_description_someone_wrote(): void
    {
        $written = $this->oil('hamed-472', 'ريحته زي الفل والياسمين.');

        $this->seed(CloneOriginalsSeeder::class);

        $written->refresh();
        $this->assertSame('ريحته زي الفل والياسمين.', $written->description);
        $this->assertSame("J'adore – Dior", $written->inspired_by);
    }

    public function test_a_mapped_row_stops_being_noindexed(): void
    {
        $blank = $this->oil('hamed-994', null);

        $this->get($blank->url())->assertSee('noindex', false);

        $this->seed(CloneOriginalsSeeder::class);

        $this->get($blank->fresh()->url())->assertDontSee('noindex', false);
    }
}
