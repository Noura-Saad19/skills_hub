<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The skills list has the search box every other admin list has.
 *
 * The exam list was searchable and the skills list was not, so an admin with
 * forty skills scrolled instead. The term sits in the address, so the pager
 * keeps it and the page can be reloaded.
 */
class SkillSearchTest extends TestCase
{
    use RefreshDatabase, Support;

    private function skill(string $en, string $ar): Skill
    {
        $cat = Cat::firstOrCreate(['name' => json_encode(['en' => 'Web', 'ar' => 'ويب'])]);

        return Skill::create([
            'name' => json_encode(['en' => $en, 'ar' => $ar]),
            'img' => 'skill.png',
            'cat_id' => $cat->id,
        ]);
    }

    public function test_the_list_shows_only_the_skills_that_match(): void
    {
        $this->skill('PHP', 'بي اتش بي');
        $this->skill('JavaScript', 'جافا سكريبت');
        $admin = $this->makeUser('admin');

        $page = $this->actingAs($admin)->get('/dashboard/skills?q=PHP')->assertOk();

        $page->assertSee('PHP');
        $page->assertDontSee('JavaScript');
        // the box keeps the term, and the clear control appears
        $page->assertSee('value="PHP"', false);
    }

    public function test_a_skill_is_found_by_its_arabic_name_too(): void
    {
        $this->skill('PHP', 'بي اتش بي');
        $this->skill('JavaScript', 'جافا سكريبت');
        $admin = $this->makeUser('admin');

        $page = $this->actingAs($admin)->get('/dashboard/skills?q=جافا')->assertOk();

        $page->assertSee('JavaScript');
        $page->assertDontSee('بي اتش بي');
    }

    public function test_a_search_that_matches_nothing_says_so(): void
    {
        $this->skill('PHP', 'بي اتش بي');
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get('/dashboard/skills?q=cobol')
            ->assertOk()
            ->assertSee(__('admin.noSkillsMatch', ['term' => 'cobol']))
            ->assertDontSee(__('admin.noSkills'));
    }

    public function test_an_empty_list_without_a_search_still_says_no_skills_yet(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get('/dashboard/skills')
            ->assertOk()
            ->assertSee(__('admin.noSkills'));
    }
}
