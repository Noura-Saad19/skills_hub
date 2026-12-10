<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Message;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every admin form label has to point at its own field, and two forms that share
 * field names on the same page have to stay apart.
 */
class AdminFormLabelTest extends TestCase
{
    use RefreshDatabase, Support;

    private function exam(): Exam
    {
        $cat = Cat::create(['name' => json_encode(['en' => 'Sample cat', 'ar' => 'تصنيف'])]);
        $skill = Skill::create([
            'cat_id' => $cat->id,
            'name' => json_encode(['en' => 'Sample skill', 'ar' => 'مهارة']),
            'img' => 'x.png',
        ]);

        return Exam::create([
            'skill_id' => $skill->id,
            'name' => json_encode(['en' => 'Sample exam', 'ar' => 'امتحان']),
            'desc' => json_encode(['en' => 'Sample desc', 'ar' => 'وصف']),
            'img' => 'x.png',
            'question_no' => 2,
            'difficulty' => 2,
            'duration_mins' => 10,
        ]);
    }

    /** No id may appear twice in a rendered page, or a label can point at the wrong field. */
    private function assertNoDuplicateIds(string $body): void
    {
        preg_match_all('/\sid="([^"]+)"/', $body, $matches);
        $duplicates = array_filter(array_count_values($matches[1]), fn ($count) => $count > 1);
        $this->assertSame([], $duplicates, 'duplicate ids: ' . json_encode($duplicates));
    }

    private function assertTied($body, string $id): void
    {
        $this->assertStringContainsString('for="' . $id . '"', $body);
        $this->assertStringContainsString('id="' . $id . '"', $body);
    }

    public function test_the_two_category_forms_do_not_share_ids()
    {
        $admin = $this->makeUser('admin');
        $body = $this->actingAs($admin)->get('/dashboard/categories')->assertOk()->getContent();

        $this->assertTied($body, 'add-name-en');
        $this->assertTied($body, 'add-name-ar');
        $this->assertTied($body, 'edit-form-name-en');
        $this->assertTied($body, 'edit-form-name-ar');

        $this->assertNoDuplicateIds($body);
    }

    public function test_the_two_skill_forms_do_not_share_ids()
    {
        $admin = $this->makeUser('admin');
        $body = $this->actingAs($admin)->get('/dashboard/skills')->assertOk()->getContent();

        foreach (['add-name-en', 'add-name-ar', 'add-img', 'add-cat-id',
                  'edit-form-name-en', 'edit-form-name-ar', 'edit-form-img', 'edit-form-cat-id'] as $id) {
            $this->assertTied($body, $id);
        }
    }

    public function test_the_exam_forms_tie_their_labels()
    {
        $admin = $this->makeUser('admin');
        $exam = $this->exam();

        $create = $this->actingAs($admin)->get('/dashboard/exams/create')->assertOk()->getContent();
        foreach (['create-name-en', 'create-name-ar', 'create-questions-no', 'create-difficulty',
                  'create-duration-mins', 'create-desc-en', 'create-desc-ar'] as $id) {
            $this->assertTied($create, $id);
        }

        $edit = $this->actingAs($admin)->get('/dashboard/exams/edit/' . $exam->id)->assertOk()->getContent();
        foreach (['edit-name-en', 'edit-name-ar', 'edit-difficulty', 'edit-duration-mins',
                  'edit-desc-en', 'edit-desc-ar'] as $id) {
            $this->assertTied($edit, $id);
        }
    }

    public function test_each_question_row_gets_its_own_ids()
    {
        $admin = $this->makeUser('admin');
        $exam = $this->exam();

        $body = $this->actingAs($admin)
            ->withSession(['current' => 'exam/' . $exam->id])
            ->get('/dashboard/exams/create-questions/' . $exam->id)
            ->assertOk()
            ->getContent();

        foreach ([1, 2] as $row) {
            $this->assertTied($body, 'question-' . $row . '-title');
            $this->assertTied($body, 'question-' . $row . '-right-ans');
            foreach ([1, 2, 3, 4] as $option) {
                $this->assertTied($body, 'question-' . $row . '-option-' . $option);
            }
        }

        $this->assertNoDuplicateIds($body);
    }

    public function test_the_message_reply_form_ties_its_labels()
    {
        $admin = $this->makeUser('admin');
        $message = Message::create([
            'name' => 'Test visitor',
            'email' => 'visitor@example.test',
            'subject' => 'Sample subject',
            'body' => 'Sample body',
        ]);

        $body = $this->actingAs($admin)->get('/dashboard/messages/show/' . $message->id)->assertOk()->getContent();

        $this->assertTied($body, 'reply-title');
        $this->assertTied($body, 'reply-body');
    }
}
