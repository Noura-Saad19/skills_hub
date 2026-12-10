<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Skill;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Saving the exam form is not the same as switching the exam off.
 *
 * update() wrote active = 0 on every save, so an administrator who only fixed a
 * typo took the exam out of the catalogue and away from the students sitting it.
 * Visibility belongs to the toggle on the exams list. The form owns the exam's
 * passing mark instead: it is set per exam, defaults to 60, and the result page
 * reads it.
 */
class AdminExamEditVisibilityTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');
    }

    private function form(array $overrides = []): array
    {
        $exam = Exam::findOrFail(1);

        return $overrides + [
            'name_en' => 'Edited name',
            'name_ar' => 'اسم معدل',
            'skill_id' => $exam->skill_id,
            'desc_en' => 'Edited description',
            'desc_ar' => 'وصف معدل',
            'difficulty' => $exam->difficulty,
            'duration_mins' => $exam->duration_mins,
            'attempts_allowed' => $exam->attempts_allowed,
            'passing_score' => $exam->passing_score,
        ];
    }

    public function test_editing_a_live_exam_leaves_it_in_the_catalogue(): void
    {
        Exam::findOrFail(1)->update(['active' => 1]);
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/dashboard/exams/update/1', $this->form())->assertRedirect();

        $fresh = Exam::findOrFail(1);
        $this->assertSame(1, (int) $fresh->active, 'saving the form switched the exam off');
        $this->assertSame('Edited name', json_decode($fresh->name, true)['en']);
        $this->assertNotNull(Exam::published()->find(1), 'the exam left the published catalogue');
    }

    public function test_editing_an_inactive_exam_leaves_it_inactive(): void
    {
        Exam::findOrFail(1)->update(['active' => 0]);
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/dashboard/exams/update/1', $this->form())->assertRedirect();

        $this->assertSame(0, (int) Exam::findOrFail(1)->active);
        $this->assertNull(Exam::published()->find(1));
    }

    public function test_the_form_sets_the_passing_mark_of_the_exam(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/dashboard/exams/update/1', $this->form(['passing_score' => 75]))->assertRedirect();

        $this->assertSame(75, (int) Exam::findOrFail(1)->passing_score);
    }

    public function test_the_passing_mark_falls_back_to_the_one_on_the_exam(): void
    {
        Exam::findOrFail(1)->update(['passing_score' => 75]);
        $admin = $this->makeUser('admin');
        $form = $this->form();
        unset($form['passing_score']);

        $this->actingAs($admin)->post('/dashboard/exams/update/1', $form)->assertRedirect();

        $this->assertSame(75, (int) Exam::findOrFail(1)->passing_score);
    }

    public function test_the_passing_mark_has_to_be_a_percentage(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)
            ->post('/dashboard/exams/update/1', $this->form(['passing_score' => 101]))
            ->assertSessionHasErrors('passing_score');

        $this->actingAs($admin)
            ->post('/dashboard/exams/update/1', $this->form(['passing_score' => -1]))
            ->assertSessionHasErrors('passing_score');
    }

    public function test_a_new_exam_starts_at_a_passing_mark_of_sixty(): void
    {
        $exam = Exam::create([
            'skill_id' => Skill::first()->id,
            'name' => json_encode(['en' => 'New exam', 'ar' => 'اختبار جديد']),
            'desc' => json_encode(['en' => 'd', 'ar' => 'د']),
            'img' => 'skills-hub-local-sample.svg',
            'question_no' => 1,
            'difficulty' => 1,
            'duration_mins' => 10,
            'active' => 0,
        ]);

        $this->assertSame(60, (int) $exam->fresh()->passing_score);
    }

    public function test_the_add_exam_form_offers_the_default_passing_mark(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get('/dashboard/exams/create')
            ->assertOk()
            ->assertSee('name="passing_score"', false)
            ->assertSee('value="60"', false);
    }

    public function test_the_api_returns_the_passing_mark(): void
    {
        Exam::findOrFail(1)->update(['passing_score' => 70]);
        Sanctum::actingAs($this->makeUser('student'));

        $this->getJson('/api/exams/show/1')
            ->assertOk()
            ->assertJsonPath('data.passing_score', 70);
    }
}
