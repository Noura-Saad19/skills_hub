<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A delete or an activate/deactivate on a dashboard list answers the row itself.
 *
 * The button used to post a form and reload the whole page, so the table was
 * queried again and the list jumped back to its first page. With the request
 * marked as coming from the page's own script, the controller answers with the
 * message and the row's new state, and the page changes the row in place. The
 * plain form post still works, for a browser without the script.
 */
class RowActionsAjaxTest extends TestCase
{
    use RefreshDatabase, Support;

    private function cat(): Cat
    {
        return Cat::create(['name' => json_encode(['en' => 'Sample cat', 'ar' => 'تصنيف'])]);
    }

    private function skill(Cat $cat): Skill
    {
        return Skill::create([
            'cat_id' => $cat->id,
            'name' => json_encode(['en' => 'Sample skill', 'ar' => 'مهارة']),
            'img' => 'x.png',
        ]);
    }

    private function exam(Skill $skill, int $questions = 0): Exam
    {
        return Exam::create([
            'skill_id' => $skill->id,
            'name' => json_encode(['en' => 'Sample exam', 'ar' => 'امتحان']),
            'desc' => json_encode(['en' => 'Sample desc', 'ar' => 'وصف']),
            'img' => 'x.png',
            'question_no' => $questions,
            'difficulty' => 2,
            'duration_mins' => 10,
        ]);
    }

    public function test_a_delete_answers_with_the_message_and_the_row_is_gone(): void
    {
        $admin = $this->makeUser('superadmin');
        $skill = $this->skill($this->cat());

        $this->actingAs($admin)
            ->postJson('/dashboard/skills/delete/' . $skill->id)
            ->assertOk()
            ->assertJson(['ok' => true, 'message' => __('admin.rowDeleted')]);

        $this->assertDatabaseMissing('skills', ['id' => $skill->id]);
    }

    public function test_a_toggle_answers_with_the_new_state(): void
    {
        $admin = $this->makeUser('superadmin');
        $skill = $this->skill($this->cat());
        $before = (bool) $skill->fresh()->active;

        $response = $this->actingAs($admin)
            ->postJson('/dashboard/skills/toggle/' . $skill->id)
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame(__('admin.rowToggled'), $response->json('message'));
        $this->assertSame(! $before, $response->json('active'), 'the answer does not carry the new state');
        $this->assertSame(! $before, (bool) $skill->fresh()->active);

        // and back again
        $this->actingAs($admin)
            ->postJson('/dashboard/skills/toggle/' . $skill->id)
            ->assertJson(['ok' => true, 'active' => $before]);

        $this->assertSame($before, (bool) $skill->fresh()->active);
    }

    public function test_an_exam_that_cannot_go_live_says_so_and_keeps_its_state(): void
    {
        $admin = $this->makeUser('superadmin');
        $exam = $this->exam($this->skill($this->cat()), 3);

        $before = (int) $exam->fresh()->active;

        $response = $this->actingAs($admin)
            ->postJson('/dashboard/exams/toggle/' . $exam->id)
            ->assertOk()
            ->assertJson(['ok' => false]);

        $this->assertSame(__('admin.toggleBlocked'), $response->json('message'));
        $this->assertSame($before, (int) $exam->fresh()->active, 'the exam changed state although it cannot go live');
    }

    public function test_a_category_delete_answers_the_same_way(): void
    {
        $admin = $this->makeUser('superadmin');
        $cat = $this->cat();

        $this->actingAs($admin)
            ->postJson('/dashboard/categories/delete/' . $cat->id)
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseMissing('cats', ['id' => $cat->id]);
    }

    public function test_a_toggle_is_a_post_and_a_get_changes_nothing(): void
    {
        $admin = $this->makeUser('admin');
        $this->app->instance('env', 'local');
        $this->seed(\Database\Seeders\LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');

        $page = $this->actingAs($admin)->get('/dashboard/categories')->assertOk();
        $page->assertSee('method="post" action="'.url('/dashboard/categories/toggle/1').'"', false);
        $page->assertSee('name="_token"', false);

        // a link would change the row on a GET, and a crawler follows links
        $this->actingAs($admin)->get('/dashboard/categories/toggle/1')->assertStatus(405);
        $this->assertTrue((bool) \App\Models\Cat::findOrFail(1)->active);

        $this->actingAs($admin)->post('/dashboard/categories/toggle/1')->assertRedirect();
        $this->assertFalse((bool) \App\Models\Cat::findOrFail(1)->active);
    }

    public function test_without_the_script_the_same_button_still_works(): void
    {
        $admin = $this->makeUser('superadmin');
        $skill = $this->skill($this->cat());

        $this->actingAs($admin)
            ->post('/dashboard/skills/delete/' . $skill->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('skills', ['id' => $skill->id]);
    }

    public function test_the_lists_carry_the_hooks_the_script_needs(): void
    {
        $admin = $this->makeUser('superadmin');
        $this->exam($this->skill($this->cat()), 1);

        foreach (['/dashboard/skills', '/dashboard/categories', '/dashboard/exams'] as $page) {
            $body = $this->actingAs($admin)->get($page)->assertOk()->getContent();
            $this->assertStringContainsString('data-row-action="delete"', $body, $page);
            $this->assertStringContainsString('data-row-action="toggle"', $body, $page);
            $this->assertStringContainsString('data-row-status', $body, $page);
            $this->assertStringContainsString('js/row-actions.js', $body, $page);
        }
    }
}
