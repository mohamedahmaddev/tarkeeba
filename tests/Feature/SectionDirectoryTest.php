<?php

namespace Tests\Feature;

use App\Models\Oil;
use App\Models\Section;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SectionDirectoryTest extends TestCase
{
    public function test_directory_counts_only_visible_catalogue_and_links_to_filtered_results(): void
    {
        $root = Section::create(['slug' => 'topic-test', 'name_ar' => 'قسم جديد', 'name_en' => 'Fixture root', 'is_active' => true]);
        $child = Section::create(['slug' => 'topic-child', 'name_ar' => 'فرع ظاهر', 'name_en' => 'Fixture child', 'parent_id' => $root->id, 'is_active' => true]);
        $hidden = Section::create(['slug' => 'topic-hidden', 'name_ar' => 'فرع مخفي', 'name_en' => 'Hidden fixture', 'parent_id' => $root->id, 'is_active' => false]);
        foreach ([[$child->id, 'visible-topic-oil', 'زيت ظاهر'], [$hidden->id, 'hidden-topic-oil', 'زيت في فرع مخفي'], [null, 'unrelated-topic-oil', 'زيت خارج القسم']] as [$section, $slug, $name]) {
            Oil::create(['slug' => $slug, 'name' => $name, 'section_id' => $section, 'is_published' => true]);
        }
        $this->get('/sections')->assertOk()->assertSee('فرع ظاهر')->assertDontSee('فرع مخفي')
            ->assertSee(__('site.sections.oils_count', ['count' => 1]))
            ->assertSee(route('oils.index', ['section' => $root->slug]), false);
        $this->get('/oils?section=topic-test')->assertOk()->assertSee('زيت ظاهر')->assertDontSee('زيت خارج القسم')->assertDontSee('زيت في فرع مخفي');
        $this->get('/sections/topic-test')->assertOk()->assertDontSee('فرع مخفي');
        app(Settings::class)->set('section_directory', false);
        $this->get('/sections')->assertOk()->assertDontSee(__('site.sections.directory_intro'));
    }

    use RefreshDatabase;
}
