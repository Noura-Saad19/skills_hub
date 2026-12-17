<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The admin lists read correctly on a second page and when a search finds
 * nothing.
 *
 * The row number used to be $loop->iteration, which restarts at 1 on every page,
 * so page two was numbered 1, 2, 3 again. And an empty list said "No exams yet"
 * whether there were no exams or a search had matched none of them.
 */
class AdminListPolishTest extends TestCase
{
    use RefreshDatabase, Support;

    private function exams(int $count): void
    {
        $cat = Cat::create(['name' => json_encode(['en' => 'Cat', 'ar' => 'تصنيف'])]);
        $skill = Skill::create([
            'name' => json_encode(['en' => 'Skill', 'ar' => 'مهارة']),
            'cat_id' => $cat->id,
            'img' => 'demo.png',
        ]);

        for ($i = 1; $i <= $count; $i++) {
            Exam::create([
                'skill_id' => $skill->id,
                'name' => json_encode(['en' => 'Exam ' . $i, 'ar' => 'اختبار ' . $i]),
                'desc' => json_encode(['en' => 'd', 'ar' => 'و']),
                'img' => 'demo-exam.png',
                'question_no' => 1,
                'difficulty' => 1,
                'duration_mins' => 10,
                'attempts_allowed' => 1,
                'is_published' => 1,
            ]);
        }
    }

    public function test_row_numbers_continue_on_the_second_page(): void
    {
        $this->makeSettings();
        $this->exams(25);
        $admin = $this->makeUser('admin');

        $second = $this->actingAs($admin)->get('/dashboard/exams?page=2')->assertOk();

        // the first number cell on page two: ten per page, so it reads 11
        preg_match('/<tbody>(.*?)<\/tbody>/s', $second->getContent(), $body);
        preg_match('/<td>\s*(\d+)\s*<\/td>/', $body[1] ?? '', $first);

        $this->assertSame('11', $first[1] ?? null, 'page two is numbered from 11, not from 1');
    }

    public function test_a_search_that_matches_nothing_says_so(): void
    {
        $this->makeSettings();
        $this->exams(3);
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get('/dashboard/exams?q=zzzznothing')
            ->assertOk()
            ->assertSee(__('admin.noExamsMatch', ['term' => 'zzzznothing']))
            ->assertDontSee(__('admin.noExams'));
    }

    public function test_a_failed_save_shows_one_error_banner_not_two(): void
    {
        $this->makeSettings();
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/dashboard/categories/store', [
            'name_en' => 'Typed Cat EN',
            'name_ar' => '',
        ])->assertSessionHasErrors('name_ar');

        $page = $this->actingAs($admin)->get('/dashboard/categories')->assertOk();
        $body = $page->getContent();

        // both dialogs sit on the page, so an include in each one printed the same
        // sentence twice: the banner belongs to the dialog that opens
        $this->assertSame(1, substr_count($body, 'alert alert-danger'),
            'the error banner is rendered once, in the dialog that reopens');
        $this->assertSame(1, substr_count($body, __('validation.required', ['attribute' => __('validation.attributes.name_ar')])),
            'the sentence itself appears once');
    }

    public function test_an_empty_list_without_a_search_still_says_no_exams_yet(): void
    {
        $this->makeSettings();
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get('/dashboard/exams')
            ->assertOk()
            ->assertSee(__('admin.noExams'));
    }
}
