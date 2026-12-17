<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Skill;
use App\Services\ExamAttempts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * An attempt whose questions are gone must not break the exam page.
 *
 * The demo rebuilds its content on a clock. An attempt that spans a rebuild can
 * find its questions deleted, and grading it used to throw a 422 at the page:
 * the student could not open the exam at all until the next reset, while a
 * signed-out visitor still got a clean 200, so the demo looked healthy from
 * outside.
 *
 * The rule now: if the questions still exist the attempt is graded as before;
 * if they are gone the attempt closes with no score, the page says the content
 * was rebuilt, and the student can start a new one.
 */
class StaleAttemptTest extends TestCase
{
    use RefreshDatabase, Support;

    private function exam(): Exam
    {
        $cat = Cat::create(['name' => json_encode(['en' => 'Demo cat', 'ar' => 'تصنيف'])]);
        $skill = Skill::create([
            'name' => json_encode(['en' => 'Demo skill', 'ar' => 'مهارة']),
            'cat_id' => $cat->id,
            'img' => 'demo.png',
        ]);

        $exam = Exam::create([
            'skill_id' => $skill->id,
            'name' => json_encode(['en' => 'Demo exam', 'ar' => 'اختبار العرض']),
            'desc' => json_encode(['en' => 'Demo', 'ar' => 'عرض']),
            'img' => 'demo-exam.png',
            'question_no' => 3,
            'difficulty' => 1,
            'duration_mins' => 10,
            'attempts_allowed' => 1,
            'is_published' => 1,
        ]);

        foreach ([1, 2, 3] as $n) {
            Question::create([
                'exam_id' => $exam->id,
                'title' => json_encode(['en' => 'Q' . $n, 'ar' => 'س' . $n]),
                'option_1' => 'one', 'option_2' => 'two', 'option_3' => 'three', 'option_4' => 'four',
                'right_ans' => 1,
            ]);
        }

        return $exam;
    }

    public function test_an_attempt_whose_questions_were_deleted_closes_cleanly_and_the_page_still_answers(): void
    {
        $exam = $this->exam();
        $student = $this->makeUser('student');

        $this->actingAs($student)->post('/exams/start/' . $exam->id)->assertRedirect();

        $attempt = DB::table('exam_user')->where('user_id', $student->id)->where('exam_id', $exam->id)->first();
        $this->assertNotNull($attempt);
        $this->assertSame('opened', $attempt->status);

        // the rebuild: the questions under the running attempt are gone
        DB::table('questions')->where('exam_id', $exam->id)->delete();

        // the page a student could not open before
        $this->actingAs($student)->get('/exams/show/' . $exam->id)
            ->assertOk()
            ->assertSee(__('web.examAttemptAbandoned'));

        $closed = DB::table('exam_user')->where('id', $attempt->id)->first();
        $this->assertSame('closed', $closed->status);
        $this->assertNull($closed->score, 'an attempt with nothing to grade carries no score');
        // the fact lives in its own column, and the review column keeps only reviews
        $this->assertNotNull($closed->abandoned_at, 'the attempt records when it was abandoned');
        $this->assertNull($closed->review, 'no review is written for an attempt with nothing to grade');
    }

    public function test_a_student_whose_attempt_was_abandoned_can_start_again(): void
    {
        $exam = $this->exam();
        $student = $this->makeUser('student');

        $this->actingAs($student)->post('/exams/start/' . $exam->id)->assertRedirect();
        DB::table('questions')->where('exam_id', $exam->id)->delete();
        $this->actingAs($student)->get('/exams/show/' . $exam->id)->assertOk();

        // the content comes back, as it does after a rebuild
        Question::create([
            'exam_id' => $exam->id,
            'title' => json_encode(['en' => 'New question', 'ar' => 'سؤال جديد']),
            'option_1' => 'one', 'option_2' => 'two', 'option_3' => 'three', 'option_4' => 'four',
            'right_ans' => 1,
        ]);

        // one attempt was allowed and one was used, but it was abandoned through
        // no fault of the student, so the start goes through
        $this->actingAs($student)->post('/exams/start/' . $exam->id)->assertRedirect();
        $this->actingAs($student)->get('/exams/questions/' . $exam->id)->assertOk();

        $this->assertSame('opened', DB::table('exam_user')->where('user_id', $student->id)->value('status'));
    }

    public function test_the_page_reports_an_abandoned_attempt_rather_than_an_admin_close(): void
    {
        $exam = $this->exam();
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/' . $exam->id)->assertRedirect();

        DB::table('questions')->where('exam_id', $exam->id)->delete();

        $page = app(ExamAttempts::class)->page($student->fresh(), $exam);

        $this->assertSame('abandoned', $page['state']);
        $this->assertTrue($page['can_start'], 'an abandoned attempt offers the start button');
    }

    public function test_a_reset_leaves_no_exam_without_its_questions(): void
    {
        config(['demo.enabled' => true]);
        $this->makeSettings();
        $this->artisan('skills-hub:demo-seed')->assertExitCode(0);

        $this->artisan('skills-hub:demo-reset')->assertExitCode(0);

        // the symptom QA saw: an exam visible with no questions under it
        $empty = DB::table('exams')
            ->leftJoin('questions', 'questions.exam_id', '=', 'exams.id')
            ->groupBy('exams.id')
            ->havingRaw('count(questions.id) = 0')
            ->count();

        $this->assertSame(0, $empty, 'no exam is left without its questions');
        $this->assertGreaterThan(0, Exam::count());
        $this->assertGreaterThan(0, Question::count());
    }
}
