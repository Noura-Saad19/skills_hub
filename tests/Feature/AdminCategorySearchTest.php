<?php

namespace Tests\Feature;

use App\Models\Cat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The categories list and the admins list carry the same search box the other
 * admin lists have.
 *
 * Both lists were built without one. Categories grew past a screen and the only
 * way to find one was to read the pages; the admins list had no way to look a
 * person up by the two things the table shows, their name and their email.
 */
class AdminCategorySearchTest extends TestCase
{
    use RefreshDatabase, Support;

    private function categories(): void
    {
        $this->makeSettings();

        Cat::forceCreate(['name' => json_encode(['en' => 'Programming', 'ar' => 'البرمجة']), 'active' => 1]);
        Cat::forceCreate(['name' => json_encode(['en' => 'Networks', 'ar' => 'الشبكات']), 'active' => 1]);
    }

    public function test_the_categories_toolbar_carries_the_search_box()
    {
        $this->categories();
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get('/dashboard/categories')
            ->assertOk()
            ->assertSee('id="cat-search"', false)
            ->assertSee(__('admin.searchCategories'));
    }

    public function test_search_returns_only_the_matching_category_by_its_english_name()
    {
        $this->categories();
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get('/dashboard/categories?q=program')
            ->assertOk()
            ->assertSee('Programming')
            ->assertDontSee('Networks');
    }

    public function test_search_matches_the_arabic_name()
    {
        $this->categories();
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get('/dashboard/categories?q=' . urlencode('الشبكات'))
            ->assertOk()
            ->assertSee('Networks')
            ->assertDontSee('Programming');
    }

    public function test_a_search_that_matches_nothing_says_so_instead_of_no_categories_yet()
    {
        $this->categories();
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get('/dashboard/categories?q=zzzznothing')
            ->assertOk()
            ->assertSee(__('admin.noCategoriesMatch', ['term' => 'zzzznothing']))
            ->assertDontSee(__('admin.noCategories'));
    }

    public function test_the_admins_list_finds_a_person_by_name_and_by_email()
    {
        $this->makeSettings();
        // the admins list sits behind the superadmin middleware
        $reader = $this->makeUser('superadmin');
        $other = $this->makeUser('admin');

        $this->actingAs($reader)->get('/dashboard/admins')
            ->assertOk()
            ->assertSee('id="admin-search"', false);

        $this->actingAs($reader)->get('/dashboard/admins?q=' . urlencode($other->name))
            ->assertOk()
            ->assertSee($other->email)
            ->assertDontSee($reader->email);

        $this->actingAs($reader)->get('/dashboard/admins?q=' . urlencode($other->email))
            ->assertOk()
            ->assertSee($other->email)
            ->assertDontSee($reader->email);
    }

    public function test_an_admins_search_that_matches_nothing_says_so()
    {
        $this->makeSettings();
        $reader = $this->makeUser('superadmin');

        $this->actingAs($reader)->get('/dashboard/admins?q=zzzznothing')
            ->assertOk()
            ->assertSee(__('admin.noAdminsMatch', ['term' => 'zzzznothing']))
            ->assertDontSee(__('admin.noAdmins'));
    }
}
