<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

/**
 * A rejected save has to say why.
 *
 * She created a skill, deleted it, and could not create it again: nothing
 * appeared and nothing was said. The server flow itself is sound (create, delete,
 * create the same name again works), so what was broken is the reporting: a
 * rejected create came back with the dialog closed and the error hidden inside
 * it, and a failed delete swallowed the reason into a shrug.
 */
class DashboardRejectionTest extends TestCase
{
    use RefreshDatabase, Support;

    private string $root;

    private string $previousPublic;

    protected function setUp(): void
    {
        parent::setUp();

        // a throwaway public folder: a test must not leave uploads in the repo
        $this->previousPublic = public_path();
        $this->root = sys_get_temp_dir().'/skills-reject-'.Str::uuid();
        File::makeDirectory($this->root.'/uploads', 0700, true);
        $this->app->instance('path.public', $this->root);
    }

    protected function tearDown(): void
    {
        $this->app->instance('path.public', $this->previousPublic);
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    private function png(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'png').'.png';
        file_put_contents($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg=='
        ));

        return new UploadedFile($path, 'pic.png', 'image/png', null, true);
    }

    private function cat(): Cat
    {
        return Cat::create(['name' => json_encode(['en' => 'Web', 'ar' => 'ويب'])]);
    }

    private function skillPayload(Cat $cat, string $name = 'Same Name'): array
    {
        return [
            'name_en' => $name,
            'name_ar' => 'نفس الاسم',
            'cat_id' => $cat->id,
            'img' => $this->png(),
        ];
    }

    public function test_a_rejected_create_reopens_the_add_dialog_with_the_reason(): void
    {
        $admin = $this->makeUser('admin');
        $cat = $this->cat();

        $this->actingAs($admin)
            ->post('/dashboard/skills/store', ['name_en' => '', 'name_ar' => '', 'cat_id' => $cat->id])
            ->assertRedirect()
            ->assertSessionHasErrors(['name_en', 'name_ar', 'img']);

        // the page the admin lands on opens the dialog the errors belong to
        $page = $this->actingAs($admin)->get('/dashboard/skills')->assertOk();
        $page->assertSee('data-open-on-load', false);
        $page->assertSee('alert alert-danger', false);
        $this->assertSame(0, Skill::count(), 'nothing was created');
    }

    public function test_the_add_dialog_stays_shut_when_nothing_was_rejected(): void
    {
        $admin = $this->makeUser('admin');

        $page = $this->actingAs($admin)->get('/dashboard/skills')->assertOk();

        $page->assertDontSee('data-open-on-load', false);
    }

    public function test_create_then_delete_then_create_the_same_name_again(): void
    {
        $admin = $this->makeUser('admin');
        $cat = $this->cat();

        $this->actingAs($admin)->post('/dashboard/skills/store', $this->skillPayload($cat))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, Skill::count(), 'the first create landed');

        $this->actingAs($admin)->post('/dashboard/skills/delete/'.Skill::first()->id)->assertRedirect();
        $this->assertSame(0, Skill::count(), 'the delete removed the row');

        $this->actingAs($admin)->post('/dashboard/skills/store', $this->skillPayload($cat))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, Skill::count(), 'the same name can be created again after the delete');
    }

    public function test_a_duplicate_the_database_refuses_is_reported_and_not_a_500(): void
    {
        $admin = $this->makeUser('admin');
        $cat = $this->cat();

        // a database built from an older export can carry a unique index on the
        // name; the app must then say what happened rather than fail
        Schema::table('skills', function (Blueprint $table) {
            $table->unique('name');
        });

        $this->actingAs($admin)->post('/dashboard/skills/store', $this->skillPayload($cat))->assertRedirect();
        $this->assertSame(1, Skill::count());

        $response = $this->actingAs($admin)->post('/dashboard/skills/store', $this->skillPayload($cat));

        $response->assertRedirect();
        $this->assertSame(1, Skill::count(), 'the duplicate was not added');

        $msg = (string) session('msg');
        $this->assertSame(__('admin.rowNotSaved'), $msg, 'the refusal is shown to the admin in words');
        $this->assertStringNotContainsString('SQLSTATE', $msg);
        $this->assertStringNotContainsString('skills', $msg, 'no table name in a message a person reads');
    }

    public function test_a_failed_delete_says_why(): void
    {
        $admin = $this->makeUser('admin');
        $cat = $this->cat();
        Skill::create([
            'name' => json_encode(['en' => 'PHP', 'ar' => 'بي اتش بي']),
            'img' => 'x.png',
            'cat_id' => $cat->id,
        ]);

        // the skill still points at the category, so the database refuses
        $this->actingAs($admin)->post('/dashboard/categories/delete/'.$cat->id)->assertRedirect();

        $msg = (string) session('msg');
        $this->assertSame(__('admin.catStillHasSkills'), $msg, 'the reason is said in words');
        $this->assertStringNotContainsString('SQLSTATE', $msg);
        $this->assertStringNotContainsString('foreign key', $msg);
        $this->assertTrue(Cat::whereKey($cat->id)->exists(), 'the category is still there');
    }

    public function test_a_successful_delete_still_reports_success(): void
    {
        $admin = $this->makeUser('admin');
        $cat = $this->cat();
        $skill = Skill::create([
            'name' => json_encode(['en' => 'PHP', 'ar' => 'بي اتش بي']),
            'img' => 'x.png',
            'cat_id' => $cat->id,
        ]);

        $this->actingAs($admin)->post('/dashboard/skills/delete/'.$skill->id)->assertRedirect();

        $this->assertSame(__('admin.rowDeleted'), session('msg'));
        $this->assertSame(0, Skill::count());
    }
}
