<?php

namespace Tests\Feature;

use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The search boxes are one control: the same field with the magnifier inside it
 * and a button that sends it, in the page search and in the sidebar filter
 * alike. The waiting state that disables a button while its form is on its way
 * is one shared script, loaded by both layouts.
 */
class SearchControlTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');
    }

    public function test_the_category_page_renders_the_same_control_for_both_searches()
    {
        $page = $this->get('/categories/show/1')->assertOk();
        $html = $page->getContent();

        $this->assertSame(2, substr_count($html, 'class="input search-control__input"'), 'the page search and the sidebar filter');
        $this->assertSame(2, substr_count($html, 'class="fa fa-search"'), 'the magnifier sits inside each field');
        $this->assertSame(2, substr_count($html, 'role="search"'));
        // only the one that sends a request has a button
        $this->assertSame(1, substr_count($html, 'class="main-button search-control__button"'));
    }

    public function test_the_sidebar_filter_sends_nothing_and_has_no_button_to_press()
    {
        $html = $this->get('/categories/show/1')->assertOk()->getContent();

        $this->assertStringContainsString('data-busy="off"', $html);
        $this->assertStringContainsString('id="category-filter-form"', $html);
        $this->assertStringContainsString('search-control--live', $html);

        // it filters as you type, so the only affordance is a clear button, and
        // it starts hidden because there is nothing to clear yet
        $this->assertStringContainsString('class="search-control__clear" hidden', $html);
        $this->assertStringContainsString('aria-label="' . __('web.clearSearch') . '"', $html);

        $this->assertStringNotContainsString('id="category-filter-btn"', $html);
        $this->assertStringNotContainsString(__('web.filterBtn', [], 'en'), $html);
    }

    public function test_the_skill_page_uses_the_same_control()
    {
        $html = $this->get('/skills/show/1')->assertOk()->getContent();

        $this->assertStringContainsString('id="exam-search-form"', $html);
        $this->assertStringContainsString('class="input search-control__input"', $html);
        $this->assertStringContainsString('class="main-button search-control__button"', $html);
        // the field is named and labelled for the browser, in the page language
        $this->assertStringContainsString('name="q"', $html);
        $this->assertStringContainsString('aria-label="' . __('web.searchSkillPlaceholder') . '"', $html);
    }

    public function test_both_layouts_load_the_shared_waiting_state()
    {
        $public = $this->get('/categories/show/1')->assertOk();
        $public->assertSee('js/form-busy.js', false);

        $admin = $this->makeUser('admin');
        $dashboard = $this->actingAs($admin)->get('/dashboard/categories');
        $dashboard->assertOk();
        $dashboard->assertSee('js/form-busy.js', false);
    }

    public function test_the_clear_button_and_the_search_button_are_translated_in_both_languages()
    {
        $this->assertNotSame(__('web.clearSearch', [], 'en'), __('web.clearSearch', [], 'ar'));

        $this->from('/')->get('/lang/set/ar')->assertRedirect();
        $html = $this->get('/categories/show/1')->assertOk()->getContent();

        $this->assertStringContainsString(__('web.clearSearch', [], 'ar'), $html);
        $this->assertStringContainsString(__('web.searchBtn', [], 'ar'), $html);
    }

    public function test_the_sidebar_costs_the_same_however_many_categories_there_are()
    {
        $count = function () {
            \DB::flushQueryLog();
            \DB::enableQueryLog();
            $this->get('/categories/show/1')->assertOk();

            return count(\DB::getQueryLog());
        };

        // one request first, so the site's own settings row is already cached and
        // the comparison is about the categories, not about a one-time read
        $this->get('/categories/show/1');

        $few = $count();

        for ($i = 0; $i < 8; $i++) {
            \App\Models\Cat::forceCreate([
                'name' => json_encode(['en' => 'Filler ' . $i, 'ar' => 'حشو ' . $i]),
                'active' => true,
            ]);
        }

        $many = $count();

        // the sidebar lists every category, so the page must not get heavier with
        // each one: no count query per row, no second query per row
        $this->assertSame($few, $many, 'the category sidebar adds queries as categories grow');
    }

    public function test_the_waiting_state_is_announced_in_the_page_language()
    {
        $public = $this->get('/categories/show/1')->assertOk();
        $public->assertSee('data-msg-busy="' . __('web.busy') . '"', false);
        $public->assertSee('css/form-busy.css', false);

        $admin = $this->makeUser('admin');
        $dashboard = $this->actingAs($admin)->get('/dashboard/categories')->assertOk();
        $dashboard->assertSee('data-msg-busy="' . __('admin.busy') . '"', false);
        $dashboard->assertSee('css/form-busy.css', false);

        // both languages, not just the default one
        $this->assertNotSame(__('web.busy', [], 'en'), __('web.busy', [], 'ar'));
        $this->from('/')->get('/lang/set/ar')->assertRedirect();
        $this->get('/categories/show/1')->assertSee('data-msg-busy="' . __('web.busy', [], 'ar') . '"', false);
    }

    public function test_a_search_that_fails_says_so_in_a_polite_live_region()
    {
        // both pages that search over ajax carry the same notice and the one
        // shared script, so a failure cannot go silent on one of them
        foreach (['/categories/show/1', '/skills/show/1'] as $page) {
            $response = $this->get($page)->assertOk();
            $response->assertSee('id="exam-search-error"', false);
            $response->assertSee('class="search-error"', false);
            $response->assertSee('role="status"', false);
            $response->assertSee('aria-live="polite"', false);
            $response->assertSee('data-msg-failed="' . __('web.searchFailed') . '"', false);
            $response->assertSee('data-search-ajax', false);
            $response->assertSee('web/js/search-ajax.js', false);

            // the notice holds no text until something fails
            $this->assertStringNotContainsString(
                'data-msg-failed="' . __('web.searchFailed') . '">' . __('web.searchFailed'),
                $response->getContent()
            );
        }

        $this->assertNotSame(
            __('web.searchFailed', [], 'en'),
            __('web.searchFailed', [], 'ar'),
            'the notice must be written, not left in one language'
        );
    }
}
