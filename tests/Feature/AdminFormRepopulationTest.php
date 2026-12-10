<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Message;
use App\Models\Question;
use App\Models\Role;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The dashboard forms must hand back what the admin typed when the server
 * rejects a submission. Synthetic rows only.
 */
class AdminFormRepopulationTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeSettings();
    }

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

    private function exam(Skill $skill): Exam
    {
        return Exam::create([
            'skill_id' => $skill->id,
            'name' => json_encode(['en' => 'Sample exam', 'ar' => 'امتحان']),
            'desc' => json_encode(['en' => 'Sample desc', 'ar' => 'وصف']),
            'img' => 'x.png',
            'question_no' => 1,
            'difficulty' => 2,
            'duration_mins' => 10,
            'active' => 1,
        ]);
    }

    private function question(Exam $exam): Question
    {
        return Question::create([
            'exam_id' => $exam->id,
            'title' => 'Original title',
            'right_ans' => 1,
            'option_1' => 'a',
            'option_2' => 'b',
            'option_3' => 'c',
            'option_4' => 'd',
        ]);
    }

    public function test_admin_profile_hands_back_the_typed_name_and_email()
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/dashboard/profile/update-info', [
            'name' => 'Typed Admin Name',
            'email' => 'not-an-email',
        ])->assertSessionHasErrors('email');

        $response = $this->actingAs($admin)->get('/dashboard/profile');
        $response->assertOk();
        $response->assertSee('value="Typed Admin Name"', false);
        $response->assertSee('value="not-an-email"', false);
    }

    public function test_admin_new_password_field_is_required()
    {
        $admin = $this->makeUser('admin');

        $response = $this->actingAs($admin)->get('/dashboard/profile');
        $response->assertOk();
        $this->assertStringContainsString(
            'name="password" autocomplete="new-password" required',
            $response->getContent()
        );
    }

    public function test_create_admin_form_hands_back_the_typed_values()
    {
        $admin = $this->makeUser('superadmin');
        $role = Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'superadmin']);

        $this->actingAs($admin)->post('/dashboard/admins/store', [
            'name' => 'Typed New Admin',
            'email' => 'bad-email',
            'password' => 'short',
            'password_confirmation' => 'short',
            'role_id' => $role->id,
        ])->assertSessionHasErrors(['email', 'password']);

        $response = $this->actingAs($admin)->get('/dashboard/admins/create');
        $response->assertOk();
        $response->assertSee('value="Typed New Admin"', false);
        $response->assertSee('value="bad-email"', false);
        $this->assertMatchesRegularExpression('/value="' . $role->id . '"\s+selected/', $response->getContent());
    }

    public function test_add_category_form_hands_back_the_typed_name()
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/dashboard/categories/store', [
            'name_en' => 'Typed Cat EN',
            'name_ar' => '',
        ])->assertSessionHasErrors('name_ar');

        $response = $this->actingAs($admin)->get('/dashboard/categories');
        $response->assertOk();
        $response->assertSee('value="Typed Cat EN"', false);
    }

    public function test_add_skill_form_hands_back_the_typed_values()
    {
        $admin = $this->makeUser('admin');
        $cat = $this->cat();

        $this->actingAs($admin)->post('/dashboard/skills/store', [
            'name_en' => 'Typed Skill EN',
            'name_ar' => 'Typed Skill AR',
            'cat_id' => $cat->id,
        ])->assertSessionHasErrors('img');

        $response = $this->actingAs($admin)->get('/dashboard/skills');
        $response->assertOk();
        $response->assertSee('value="Typed Skill EN"', false);
        $response->assertSee('value="Typed Skill AR"', false);
        $this->assertMatchesRegularExpression('/value="' . $cat->id . '"\s+selected/', $response->getContent());
    }

    public function test_create_exam_form_hands_back_the_typed_values()
    {
        $admin = $this->makeUser('admin');
        $skill = $this->skill($this->cat());

        $this->actingAs($admin)->post('/dashboard/exams/store', [
            'name_en' => 'Typed Exam EN',
            'name_ar' => 'Typed Exam AR',
            'skill_id' => $skill->id,
            'desc_en' => 'Typed desc EN',
            'desc_ar' => 'Typed desc AR',
            'questions_no' => 3,
            'difficulty' => 4,
            'duration_mins' => 25,
        ])->assertSessionHasErrors('img');

        $response = $this->actingAs($admin)->get('/dashboard/exams/create');
        $response->assertOk();
        $response->assertSee('value="Typed Exam EN"', false);
        $response->assertSee('value="Typed Exam AR"', false);
        $response->assertSee('value="3"', false);
        $response->assertSee('value="4"', false);
        $response->assertSee('value="25"', false);
        $response->assertSee('>Typed desc EN</textarea>', false);
        $response->assertSee('>Typed desc AR</textarea>', false);
        $this->assertMatchesRegularExpression('/value="' . $skill->id . '"\s+selected/', $response->getContent());
    }

    public function test_edit_exam_form_hands_back_the_typed_values()
    {
        $admin = $this->makeUser('admin');
        $exam = $this->exam($this->skill($this->cat()));

        $this->actingAs($admin)->post('/dashboard/exams/update/' . $exam->id, [
            'name_en' => 'Typed Edited EN',
            'name_ar' => 'Typed Edited AR',
            'skill_id' => 9999,
            'desc_en' => 'Typed edit desc EN',
            'desc_ar' => 'Typed edit desc AR',
            'difficulty' => 5,
            'duration_mins' => 30,
        ])->assertSessionHasErrors('skill_id');

        $response = $this->actingAs($admin)->get('/dashboard/exams/edit/' . $exam->id);
        $response->assertOk();
        $response->assertSee('value="Typed Edited EN"', false);
        $response->assertSee('Typed edit desc EN</textarea>', false);
        $response->assertSee('value="5"', false);
        $response->assertSee('value="30"', false);
    }

    public function test_edit_question_form_hands_back_the_typed_values()
    {
        $admin = $this->makeUser('admin');
        $exam = $this->exam($this->skill($this->cat()));
        $question = $this->question($exam);

        $this->actingAs($admin)->post('/dashboard/exams/update-questions/' . $exam->id . '/' . $question->id, [
            'title' => 'Typed Question',
            'right_ans' => 2,
            'option_1' => 'w',
            'option_2' => '',
            'option_3' => 'y',
            'option_4' => 'z',
        ])->assertSessionHasErrors('option_2');

        $response = $this->actingAs($admin)->get('/dashboard/exams/edit-questions/' . $exam->id . '/' . $question->id);
        $response->assertOk();
        $response->assertSee('value="Typed Question"', false);
        $response->assertSee('value="w"', false);
        $response->assertSee('value="y"', false);
        $response->assertSee('value="z"', false);
    }

    public function test_failed_category_edit_reopens_the_modal_with_the_typed_values()
    {
        $admin = $this->makeUser('admin');
        $cat = $this->cat();

        $this->actingAs($admin)->post('/dashboard/categories/update', [
            'id' => $cat->id,
            'name_en' => 'Typed Cat Edit EN',
            'name_ar' => '',
        ])->assertSessionHasErrors('name_ar');

        $response = $this->actingAs($admin)->get('/dashboard/categories');
        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString('data-open-on-load', $html);
        $this->assertStringContainsString('id="edit-form-id" value="' . $cat->id . '"', $html);
        $response->assertSee('value="Typed Cat Edit EN"', false);
        // the add form must not be filled with the rejected edit
        $this->assertSame(1, substr_count($html, 'value="Typed Cat Edit EN"'));
    }

    public function test_failed_skill_edit_reopens_the_modal_with_the_typed_values()
    {
        $admin = $this->makeUser('admin');
        $cat = $this->cat();
        $skill = $this->skill($cat);

        $this->actingAs($admin)->post('/dashboard/skills/update', [
            'id' => $skill->id,
            'name_en' => 'Typed Skill Edit EN',
            'name_ar' => '',
            'cat_id' => $cat->id,
        ])->assertSessionHasErrors('name_ar');

        $response = $this->actingAs($admin)->get('/dashboard/skills');
        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString('data-open-on-load', $html);
        $this->assertStringContainsString('id="edit-form-id" value="' . $skill->id . '"', $html);
        $response->assertSee('value="Typed Skill Edit EN"', false);
        $this->assertSame(1, substr_count($html, 'value="Typed Skill Edit EN"'));
        $this->assertMatchesRegularExpression(
            '/id="edit-form-cat-id".*?value="' . $cat->id . '"\s+selected/s',
            $html
        );
    }

    public function test_failed_question_batch_keeps_each_row_with_its_own_values()
    {
        $admin = $this->makeUser('admin');
        $skill = $this->skill($this->cat());
        $exam = Exam::create([
            'skill_id' => $skill->id,
            'name' => json_encode(['en' => 'Sample exam', 'ar' => 'امتحان']),
            'desc' => json_encode(['en' => 'Sample desc', 'ar' => 'وصف']),
            'img' => 'x.png',
            'question_no' => 3,
            'difficulty' => 2,
            'duration_mins' => 10,
            'active' => 0,
        ]);

        $this->actingAs($admin)->post('/dashboard/exams/store-questions/' . $exam->id, [
            'titles' => ['First question', 'Second question', 'Third question'],
            'right_ans' => [1, 2, 3],
            'options_1s' => ['a1', 'b1', 'c1'],
            'options_2s' => ['a2', 'b2', 'c2'],
            'options_3s' => ['a3', 'b3', ''],
            'options_4s' => ['a4', 'b4', 'c4'],
        ])->assertSessionHasErrors('options_3s.2');

        $response = $this->actingAs($admin)->get('/dashboard/exams/create-questions/' . $exam->id);
        $response->assertOk();
        $html = $response->getContent();

        preg_match_all('/name="titles\[\]"\s+value="([^"]*)"/', $html, $titles);
        preg_match_all('/name="right_ans\[\]"\s+value="([^"]*)"/', $html, $answers);
        preg_match_all('/name="options_3s\[\]"\s+value="([^"]*)"/', $html, $thirds);

        $this->assertSame(['First question', 'Second question', 'Third question'], $titles[1]);
        $this->assertSame(['1', '2', '3'], $answers[1]);
        $this->assertSame(['a3', 'b3', ''], $thirds[1]);
    }

    public function test_message_reply_form_hands_back_the_typed_title()
    {
        $admin = $this->makeUser('admin');
        $message = Message::create([
            'name' => 'Visitor',
            'email' => 'visitor@example.test',
            'subject' => 'Sample subject',
            'body' => 'Sample question',
        ]);

        $this->actingAs($admin)->post('/dashboard/messages/response/' . $message->id, [
            'title' => 'Typed Reply Title',
            'body' => '',
        ])->assertSessionHasErrors('body');

        $response = $this->actingAs($admin)->get('/dashboard/messages/show/' . $message->id);
        $response->assertOk();
        $response->assertSee('value="Typed Reply Title"', false);
    }
}
