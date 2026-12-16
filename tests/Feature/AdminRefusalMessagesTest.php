<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Skill;
use App\Models\User;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * What the dashboard says when the database refuses, and what it must never say.
 *
 * Deleting an exam that students had attempted answered with the database's own
 * message: the SQLSTATE, the constraint name, the database name and the table.
 * The refusal is now a sentence, and a row that is not there is a 404 with a
 * sentence instead of the framework's "No query results for model [...]".
 */
class AdminRefusalMessagesTest extends TestCase
{
    use RefreshDatabase, Support;

    private function admin(): User
    {
        return $this->makeUser('admin');
    }

    private function examWithAnAttempt(): Exam
    {
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');

        $exam = Exam::firstOrFail();
        $student = $this->makeUser('student');
        DB::table('exam_user')->insert([
            'user_id' => $student->id,
            'exam_id' => $exam->id,
            'status' => 'opened',
            'started_at' => now(),
            'attempts_used' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $exam;
    }

    public function test_deleting_an_exam_that_has_attempts_says_what_to_do_instead(): void
    {
        $exam = $this->examWithAnAttempt();

        $response = $this->actingAs($this->admin())
            ->postJson('/dashboard/exams/delete/'.$exam->id);

        $response->assertOk()->assertJson(['ok' => false]);
        $this->assertSame(__('admin.examStillHasAttempts'), $response->json('message'));

        $message = (string) $response->json('message');
        foreach (['SQLSTATE', '23000', 'foreign key', 'exam_user', 'constraint', 'database'] as $leak) {
            $this->assertStringNotContainsStringIgnoringCase($leak, $message, "$leak reached the page");
        }

        $this->assertTrue(Exam::whereKey($exam->id)->exists(), 'the exam is still there');
    }

    public function test_the_same_refusal_is_a_flash_message_without_javascript(): void
    {
        $exam = $this->examWithAnAttempt();

        $this->actingAs($this->admin())
            ->post('/dashboard/exams/delete/'.$exam->id)
            ->assertRedirect();

        $this->assertSame(__('admin.examStillHasAttempts'), (string) session('msg'));
    }

    public function test_deleting_an_exam_nobody_sat_still_works(): void
    {
        $exam = $this->examWithAnAttempt();
        DB::table('exam_user')->delete();

        $this->actingAs($this->admin())
            ->postJson('/dashboard/exams/delete/'.$exam->id)
            ->assertOk()
            ->assertJson(['ok' => true, 'message' => __('admin.rowDeleted')]);

        $this->assertFalse(Exam::whereKey($exam->id)->exists());
    }

    public function test_deleting_a_skill_that_still_has_exams_says_so(): void
    {
        $exam = $this->examWithAnAttempt();
        DB::table('exam_user')->delete();
        $skill = Skill::findOrFail($exam->skill_id);

        $response = $this->actingAs($this->admin())
            ->postJson('/dashboard/skills/delete/'.$skill->id)
            ->assertOk()
            ->assertJson(['ok' => false]);

        $this->assertSame(__('admin.skillStillHasExams'), $response->json('message'));
    }

    public function test_a_row_that_is_not_there_is_a_404_in_words(): void
    {
        $this->actingAs($this->admin());

        foreach (['/dashboard/categories/delete/999999', '/dashboard/skills/delete/999999', '/dashboard/exams/delete/999999'] as $url) {
            $response = $this->postJson($url)->assertNotFound();

            $this->assertSame(__('admin.rowMissing'), $response->json('message'));
            $this->assertStringNotContainsString('App\\Models', (string) $response->json('message'));
            $this->assertStringNotContainsString('No query results', (string) $response->json('message'));
        }
    }
}
