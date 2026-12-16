<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Exam;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * An id in the address is a number.
 *
 * MySQL casts "1x" to 1 and answers with the first row, so /skills/show/1x
 * returned skill 1 on the live demo. The public routes carry a numeric
 * constraint now, so a suffix is a 404 on every database.
 */
class PublicIdIsANumberTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');
        $this->makeSettings();
    }

    public function test_a_number_with_a_suffix_is_not_a_row(): void
    {
        $cat = Cat::firstOrFail();
        $exam = Exam::firstOrFail();

        $this->get('/skills/show/'.$exam->skill_id.'x')->assertNotFound();
        $this->get('/categories/show/'.$cat->id.'x')->assertNotFound();
        $this->get('/exams/show/'.$exam->id.'x')->assertNotFound();
    }

    public function test_the_plain_number_still_works(): void
    {
        $cat = Cat::firstOrFail();
        $exam = Exam::firstOrFail();

        $this->get('/skills/show/'.$exam->skill_id)->assertOk();
        $this->get('/categories/show/'.$cat->id)->assertOk();
        $this->get('/exams/show/'.$exam->id)->assertOk();
    }
}
