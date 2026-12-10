<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategorySearchTest extends TestCase
{
    use RefreshDatabase, Support;

    private function category(): Cat
    {
        $this->makeSettings();

        $cat = Cat::forceCreate([
            'name' => json_encode(['en' => 'Programming', 'ar' => 'البرمجة']),
            'active' => 1,
        ]);

        Skill::forceCreate([
            'cat_id' => $cat->id,
            'name' => json_encode(['en' => 'Alpha basics', 'ar' => 'أساسيات ألفا']),
            'img' => 'x.png',
            'active' => 1,
        ]);

        Skill::forceCreate([
            'cat_id' => $cat->id,
            'name' => json_encode(['en' => 'Beta networks', 'ar' => 'شبكات بيتا']),
            'img' => 'y.png',
            'active' => 1,
        ]);

        return $cat;
    }

    public function test_search_returns_only_the_matching_skill()
    {
        $cat = $this->category();

        $this->get("/categories/show/{$cat->id}?q=alpha")
            ->assertOk()
            ->assertSee('Alpha basics')
            ->assertDontSee('Beta networks');
    }

    public function test_search_matches_the_arabic_name_with_a_different_hamza()
    {
        $cat = $this->category();

        // typed without the hamza, stored with it
        $this->get("/categories/show/{$cat->id}?q=" . urlencode('اساسيات'))
            ->assertOk()
            ->assertSee('Alpha basics')
            ->assertDontSee('Beta networks');
    }

    public function test_search_with_no_match_says_so()
    {
        $cat = $this->category();

        $this->get("/categories/show/{$cat->id}?q=zzzz")
            ->assertOk()
            ->assertSee(__('web.noSearchResultsSkills'));
    }
}
