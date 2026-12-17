<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The image field has to say what was picked, before it is saved.
 *
 * A plain file input keeps its "choose file" text after a pick, so a chosen file
 * looks exactly like no file at all. The field is one Blade component used by the
 * add and the edit dialog on the skill and the exam lists, and these tests hold
 * the markup that makes it work: the status line a screen reader hears, the clear
 * control, the thumbnail, and the picture an edit dialog opens with.
 *
 * What a browser does with that markup is checked in the browser, not here.
 */
class ImageInputFeedbackTest extends TestCase
{
    use RefreshDatabase, Support;

    private function cat(): Cat
    {
        return Cat::create(['name' => json_encode(['en' => 'Web', 'ar' => 'ويب'])]);
    }

    private function skill(string $img = 'skill.png'): Skill
    {
        return Skill::create([
            'name' => json_encode(['en' => 'PHP', 'ar' => 'بي اتش بي']),
            'img' => $img,
            'cat_id' => $this->cat()->id,
        ]);
    }

    private function exam(string $img): Exam
    {
        return Exam::create([
            'name' => json_encode(['en' => 'PHP basics', 'ar' => 'أساسيات']),
            'desc' => json_encode(['en' => 'A short exam', 'ar' => 'امتحان قصير']),
            'img' => $img,
            'skill_id' => $this->skill()->id,
            'question_no' => 1,
            'difficulty' => 1,
            'duration_mins' => 10,
        ]);
    }

    public function test_the_skill_dialogs_offer_the_feedback_the_field_needs(): void
    {
        $this->skill();
        $admin = $this->makeUser('admin');

        $page = $this->actingAs($admin)->get('/dashboard/skills')->assertOk();

        // the add dialog and the edit dialog both carry it
        $page->assertSee('data-image-input', false);
        $page->assertSee('id="add-img"', false);
        $page->assertSee('id="edit-form-img"', false);

        // announced: a polite status line, tied to the input
        $page->assertSee('id="add-img-status"', false);
        $page->assertSee('role="status"', false);
        $page->assertSee('aria-live="polite"', false);
        $page->assertSee('aria-describedby="add-img-hint add-img-status add-img-error"', false);

        // a clear control that cannot submit anything by itself
        $page->assertSee('data-image-clear', false);
        $page->assertSee('type="button" class="btn btn-sm btn-link text-danger p-0" data-image-clear', false);

        // the sentences the field announces, from the lang files
        $page->assertSee('data-msg-chosen="'.e(__('admin.fileChosen')).'"', false);
        $page->assertSee('data-msg-cleared="'.e(__('admin.fileCleared')).'"', false);
        $page->assertSee('data-msg-not-image="'.e(__('admin.notAnImage')).'"', false);

        // a refusal is announced as an alert, so the sentence is not repeated in
        // the status line as well
        $page->assertSee('id="add-img-error" role="alert"', false);

        // the row's edit button carries the picture the dialog opens with
        $page->assertSee('data-img-url="'.asset('uploads/skill.png').'"', false);
    }

    public function test_the_field_carries_the_size_limit_the_server_enforces(): void
    {
        $this->skill();
        $admin = $this->makeUser('admin');

        $page = $this->actingAs($admin)->get('/dashboard/skills')->assertOk();

        // the same constant the validation rule reads, so the sentence under the
        // field and the refusal cannot drift apart
        $page->assertSee('data-max-bytes="'.(\App\Services\RasterUpload::MAX_KILOBYTES * 1024).'"', false);
        $page->assertSee('data-msg-too-big="'.e(__('admin.imageTooBig')).'"', false);
    }

    public function test_the_exam_edit_page_opens_with_the_stored_picture(): void
    {
        $exam = $this->exam('exam.png');
        $admin = $this->makeUser('admin');

        $page = $this->actingAs($admin)->get('/dashboard/exams/edit/'.$exam->id)->assertOk();

        $page->assertSee('data-image-input', false);
        $page->assertSee('id="exam-img-input"', false);
        $page->assertSee('id="exam-img-input-preview"', false);
        $page->assertSee('is-visible', false);
        $page->assertSee('src="'.asset('uploads/exam.png').'"', false);
        $page->assertSee('id="exam-img-input-name">exam.png<', false);
        // the picture is described for a screen reader
        $page->assertSee('alt="'.e(__('admin.currentImage')).'"', false);
    }

    public function test_the_exam_add_page_starts_with_no_picture(): void
    {
        $admin = $this->makeUser('admin');

        $page = $this->actingAs($admin)->get('/dashboard/exams/create')->assertOk();

        $page->assertSee('id="exam-img-input"', false);
        $page->assertSee('id="exam-img-input-preview"', false);
        $page->assertDontSee('is-visible', false);
        $page->assertDontSee('alt="'.e(__('admin.currentImage')).'"', false);
    }

    public function test_the_field_speaks_arabic_when_the_dashboard_does(): void
    {
        $admin = $this->makeUser('admin');

        $page = $this->withSession(['lang' => 'ar'])->actingAs($admin)->get('/dashboard/skills')->assertOk();

        $page->assertSee('data-msg-chosen="'.e(__('admin.fileChosen', [], 'ar')).'"', false);
        $page->assertSee('data-msg-cleared="'.e(__('admin.fileCleared', [], 'ar')).'"', false);
        $page->assertSee(e(__('admin.clearChoice', [], 'ar')), false);
        $page->assertSee(e(__('admin.chooseFile', [], 'ar')), false);
    }

    public function test_the_dashboard_loads_the_one_script_and_stylesheet_that_drive_it(): void
    {
        $admin = $this->makeUser('admin');

        $page = $this->actingAs($admin)->get('/dashboard/skills')->assertOk();

        $page->assertSee(asset('js/image-input.js'), false);
        $page->assertSee(asset('css/image-input.css'), false);
        $this->assertFileExists(public_path('js/image-input.js'));
        $this->assertFileExists(public_path('css/image-input.css'));
    }
}
