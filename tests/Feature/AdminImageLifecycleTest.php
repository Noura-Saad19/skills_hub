<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * An uploaded image is a file on disk with a name in a column, and the two have
 * to move together. They did not: the old code looked for 'uploads/'.$name,
 * a path relative to the project root rather than public/, so the check never
 * found anything, the delete never ran, and every replaced or removed image
 * stayed on disk for good. These tests hold the file side of that.
 */
class AdminImageLifecycleTest extends TestCase
{
    use RefreshDatabase, Support;

    private string $root;

    private string $previousPublic;

    protected function setUp(): void
    {
        parent::setUp();

        // a throwaway public folder, so the tests never touch the real one
        $this->previousPublic = public_path();
        $this->root = sys_get_temp_dir().'/skills-images-'.Str::uuid();
        File::makeDirectory($this->root.'/uploads', 0700, true);
        $this->app->instance('path.public', $this->root);
    }

    protected function tearDown(): void
    {
        $this->app->instance('path.public', $this->previousPublic);
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    private function png(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aGd0AAAAASUVORK5CYII=');
    }

    private function imageOnDisk(?string $name = null): string
    {
        $name = $name ?: Str::uuid().'.png';
        File::put($this->root.'/uploads/'.$name, $this->png());

        return $name;
    }

    private function pathOf(string $name): string
    {
        return $this->root.'/uploads/'.$name;
    }

    private function cat(): Cat
    {
        return Cat::create(['name' => json_encode(['en' => 'Web', 'ar' => 'ويب'])]);
    }

    private function skill(string $img, ?Cat $cat = null): Skill
    {
        return Skill::create([
            'name' => json_encode(['en' => 'PHP', 'ar' => 'بي اتش بي']),
            'img' => $img,
            'cat_id' => ($cat ?: $this->cat())->id,
        ]);
    }

    private function exam(string $img, ?Skill $skill = null): Exam
    {
        return Exam::create([
            'name' => json_encode(['en' => 'PHP basics', 'ar' => 'أساسيات']),
            'desc' => json_encode(['en' => 'A short exam', 'ar' => 'امتحان قصير']),
            'img' => $img,
            'skill_id' => ($skill ?: $this->skill($this->imageOnDisk()))->id,
            'question_no' => 1,
            'difficulty' => 1,
            'duration_mins' => 10,
        ]);
    }

    public function test_deleting_a_skill_removes_its_image_from_disk(): void
    {
        $admin = $this->makeUser('admin');
        $img = $this->imageOnDisk();
        $skill = $this->skill($img);

        $this->actingAs($admin)
            ->post('/dashboard/skills/delete/'.$skill->id)
            ->assertRedirect();

        $this->assertFileDoesNotExist($this->pathOf($img), 'the image outlived the row it belonged to');
        $this->assertDatabaseMissing('skills', ['id' => $skill->id]);
        $this->assertSame(__('admin.rowDeleted'), session('msg'));
    }

    public function test_replacing_a_skill_image_removes_the_old_file_and_keeps_the_new_one(): void
    {
        $admin = $this->makeUser('admin');
        $cat = $this->cat();
        $old = $this->imageOnDisk();
        $skill = $this->skill($old, $cat);

        $this->actingAs($admin)->post('/dashboard/skills/update', [
            'id' => $skill->id,
            'name_en' => 'PHP 8',
            'name_ar' => 'بي اتش بي 8',
            'cat_id' => $cat->id,
            'img' => UploadedFile::fake()->createWithContent('replacement.png', $this->png()),
        ])->assertRedirect();

        $fresh = $skill->fresh();
        $this->assertNotSame($old, $fresh->img, 'the row kept the old name');
        $this->assertFileDoesNotExist($this->pathOf($old), 'the replaced image was left on disk');
        $this->assertFileExists($this->pathOf($fresh->img), 'the new image is missing');
        $this->assertSame($this->png(), File::get($this->pathOf($fresh->img)));
    }

    public function test_a_skill_whose_image_is_already_gone_still_deletes(): void
    {
        $admin = $this->makeUser('admin');
        // the row points at a name with no file behind it, which is what a
        // restored database looks like
        $skill = $this->skill('gone-already.png');

        $this->actingAs($admin)
            ->post('/dashboard/skills/delete/'.$skill->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('skills', ['id' => $skill->id]);
        $this->assertSame(__('admin.rowDeleted'), session('msg'), 'a missing file must not turn a delete into a failure');
    }

    public function test_a_stored_name_cannot_reach_outside_the_uploads_folder(): void
    {
        $admin = $this->makeUser('admin');
        File::put($this->root.'/keep-me.txt', 'not an upload');
        $skill = $this->skill('../keep-me.txt');

        $this->actingAs($admin)
            ->post('/dashboard/skills/delete/'.$skill->id)
            ->assertRedirect();

        $this->assertFileExists($this->root.'/keep-me.txt', 'a row reached outside the uploads folder');
        $this->assertDatabaseMissing('skills', ['id' => $skill->id]);
    }

    public function test_deleting_an_exam_removes_its_image_from_disk(): void
    {
        $admin = $this->makeUser('admin');
        $img = $this->imageOnDisk();
        $exam = $this->exam($img);

        $this->actingAs($admin)
            ->post('/dashboard/exams/delete/'.$exam->id)
            ->assertRedirect();

        $this->assertFileDoesNotExist($this->pathOf($img), 'the exam image was left behind');
        $this->assertDatabaseMissing('exams', ['id' => $exam->id]);
    }

    public function test_replacing_an_exam_image_removes_the_old_file_and_keeps_the_new_one(): void
    {
        $admin = $this->makeUser('admin');
        $skill = $this->skill($this->imageOnDisk());
        $old = $this->imageOnDisk();
        $exam = $this->exam($old, $skill);

        $this->actingAs($admin)->post('/dashboard/exams/update/'.$exam->id, [
            'name_en' => 'PHP basics',
            'name_ar' => 'أساسيات',
            'desc_en' => 'A short exam',
            'desc_ar' => 'امتحان قصير',
            'skill_id' => $skill->id,
            'difficulty' => 1,
            'duration_mins' => 10,
            'img' => UploadedFile::fake()->createWithContent('replacement.png', $this->png()),
        ])->assertRedirect();

        $fresh = $exam->fresh();
        $this->assertNotSame($old, $fresh->img, 'the row kept the old name');
        $this->assertFileDoesNotExist($this->pathOf($old), 'the replaced image was left on disk');
        $this->assertFileExists($this->pathOf($fresh->img), 'the new image is missing');
    }
}
