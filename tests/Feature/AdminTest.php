<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\Question;
use App\Models\Report;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The admin side had no tests at all: the report queue, the verify button on a
 * trader and the sections editor are the three an admin uses most.
 */
class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['username' => 'admin_'.str()->random(6), 'is_admin' => true]);
    }

    private function member(): User
    {
        return User::factory()->create(['username' => 'member_'.str()->random(6)]);
    }

    private function report(string $status = Report::STATUS_OPEN): Report
    {
        $question = Question::query()->create([
            'user_id' => $this->member()->id,
            'title' => 'سؤال للاختبار عن نسب التشغيل',
            'slug' => 'swal-llakhtbar-'.str()->random(5),
            'body' => 'سؤال للاختبار عن نسب التشغيل والكحول.',
            'status' => 'published',
            'is_seeded' => false,
        ]);

        // The morph alias, as the app stores it: the queue resolves the model
        // through the alias, so a full class name would not render.
        $report = Report::query()->create([
            'user_id' => $this->member()->id,
            'reportable_type' => 'question',
            'reportable_id' => $question->id,
            'reason' => 'spam',
            'details' => 'محتوى مزعج للاختبار',
        ]);

        if ($status !== Report::STATUS_OPEN) {
            $report->forceFill(['status' => $status])->save();
        }

        return $report;
    }

    public function test_a_member_cannot_open_the_admin_side(): void
    {
        $this->actingAs($this->member())->get('/admin/reports')->assertForbidden();
        $this->actingAs($this->member())->get('/admin/sections')->assertForbidden();
        $this->actingAs($this->member())->patch('/admin/reports/'.($this->report()->id), ['status' => 'resolved'])->assertForbidden();
    }

    public function test_the_report_queue_shows_open_reports_and_filters_by_status(): void
    {
        $open = $this->report();
        $resolved = $this->report(Report::STATUS_RESOLVED);

        $this->actingAs($this->admin())->get('/admin/reports')
            ->assertOk()
            ->assertSee('محتوى مزعج للاختبار')
            ->assertSee(route('admin.reports.handle', $open), false)
            ->assertDontSee(route('admin.reports.handle', $resolved), false);

        $this->actingAs($this->admin())->get('/admin/reports?status=resolved')
            ->assertOk()
            ->assertSee(route('admin.reports.handle', $resolved), false)
            ->assertDontSee(route('admin.reports.handle', $open), false);
    }

    public function test_an_admin_resolves_a_report_and_it_leaves_the_open_queue(): void
    {
        $report = $this->report();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch(route('admin.reports.handle', $report), ['status' => 'resolved'])
            ->assertRedirect();

        $report->refresh();
        $this->assertSame(Report::STATUS_RESOLVED, $report->status);
        $this->assertSame($admin->id, $report->handled_by);
        $this->assertNotNull($report->handled_at);

        $this->actingAs($admin)->get('/admin/reports')
            ->assertOk()
            ->assertDontSee(route('admin.reports.handle', $report), false);
    }

    public function test_a_status_the_queue_does_not_know_is_refused(): void
    {
        $report = $this->report();

        $this->actingAs($this->admin())
            ->patch(route('admin.reports.handle', $report), ['status' => 'deleted'])
            ->assertStatus(422);

        $this->assertSame(Report::STATUS_OPEN, $report->refresh()->status);
    }

    public function test_the_verify_button_marks_a_trader_and_unmarks_it(): void
    {
        $house = House::query()->create([
            'slug' => 'mhl-lltahqiq',
            'name' => 'محل للتحقيق',
            'kind' => House::KIND_SHOP,
            'area' => 'العتبة',
            'is_verified' => false,
            'source_kind' => House::SOURCE_WEB,
            'source_url' => 'https://example.com/dir',
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)->patch(route('admin.houses.verify', $house))->assertRedirect();
        $this->assertTrue($house->refresh()->is_verified);

        $this->actingAs($admin)->patch(route('admin.houses.verify', $house))->assertRedirect();
        $this->assertFalse($house->refresh()->is_verified);
    }

    public function test_the_verify_button_changes_the_badge_a_visitor_sees(): void
    {
        $house = House::query()->create([
            'slug' => 'mhl-llshyb',
            'name' => 'محل الشيب',
            'kind' => House::KIND_SHOP,
            'area' => 'العتبة',
            'is_verified' => false,
            'source_kind' => House::SOURCE_WEB,
            'source_url' => 'https://example.com/dir',
        ]);

        $this->get('/traders')->assertOk()->assertDontSee(__('site.traders.verified'));

        $this->actingAs($this->admin())->patch(route('admin.houses.verify', $house));

        $this->get('/traders')->assertOk()->assertSee(__('site.traders.verified'));
    }

    public function test_the_sections_editor_lists_creates_and_updates_sections(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/sections')->assertOk()->assertSee(__('site.admin.new_section'));

        $this->actingAs($admin)->post(route('admin.sections.store'), [
            'name_ar' => 'قسم للاختبار',
            'name_en' => 'Test Section',
            'position' => 3,
        ])->assertRedirect();

        $section = Section::query()->where('name_ar', 'قسم للاختبار')->firstOrFail();
        $this->assertSame('test-section', $section->slug);
        $this->assertTrue((bool) $section->is_active);
        $this->assertSame(3, (int) $section->position);

        $this->actingAs($admin)->put(route('admin.sections.update', $section), [
            'name_ar' => 'قسم بعد التعديل',
            'name_en' => 'Test Section',
            'position' => 5,
            'parent_id' => $section->id,
        ])->assertRedirect();

        $section->refresh();
        $this->assertSame('قسم بعد التعديل', $section->name_ar);
        $this->assertNull($section->parent_id, 'a section cannot be its own parent');
        $this->assertFalse((bool) $section->is_active, 'an unchecked is_active box means the section is off');
    }

    public function test_the_sections_editor_refuses_a_section_without_a_name(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.sections.store'), ['name_ar' => '', 'name_en' => ''])
            ->assertSessionHasErrors(['name_ar', 'name_en']);
    }

    public function test_the_sections_editor_deletes_a_section(): void
    {
        $section = Section::query()->create([
            'slug' => 'section-to-delete',
            'name_ar' => 'قسم هيتشال',
            'name_en' => 'Section to delete',
            'is_active' => true,
            'position' => 1,
        ]);

        $this->actingAs($this->admin())->delete(route('admin.sections.destroy', $section))->assertRedirect();

        $this->assertNull(Section::query()->find($section->id));
    }
}
