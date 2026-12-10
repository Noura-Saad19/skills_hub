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

        $this->assertSame(2, substr_count($html, 'search-control__input'), 'the page search and the sidebar filter');
        $this->assertSame(1, substr_count($html, 'search-control--stacked'), 'only the sidebar control stacks');
        $this->assertSame(2, substr_count($html, 'class="fa fa-search"'), 'the magnifier sits inside each field');
        $this->assertSame(2, substr_count($html, 'search-control__button'), 'each control has its own button');
        $this->assertSame(2, substr_count($html, 'role="search"'));
    }

    public function test_the_sidebar_filter_keeps_its_own_labels_and_sends_nothing()
    {
        $html = $this->get('/categories/show/1')->assertOk()->getContent();

        // the filter form has no action and opts out of the shared waiting state:
        // its button filters the list in the browser
        $this->assertStringContainsString('data-busy="off"', $html);
        $this->assertStringContainsString('id="category-filter-form"', $html);
        $this->assertStringContainsString('id="category-filter-btn"', $html);
        $this->assertStringContainsString(__('web.filterBtn'), $html);
        $this->assertStringContainsString(__('web.searchBtn'), $html);
    }

    public function test_the_skill_page_uses_the_same_control()
    {
        $html = $this->get('/skills/show/1')->assertOk()->getContent();

        $this->assertStringContainsString('id="exam-search-form"', $html);
        $this->assertStringContainsString('class="input search-control__input"', $html);
        $this->assertStringContainsString('search-control__button', $html);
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

    public function test_the_filter_button_label_is_translated_in_both_languages()
    {
        $this->assertNotSame(__('web.filterBtn', [], 'en'), __('web.filterBtn', [], 'ar'));

        $this->from('/')->get('/lang/set/ar')->assertRedirect();
        $html = $this->get('/categories/show/1')->assertOk()->getContent();

        $this->assertStringContainsString(__('web.filterBtn', [], 'ar'), $html);
        $this->assertStringContainsString(__('web.searchBtn', [], 'ar'), $html);
    }
}
