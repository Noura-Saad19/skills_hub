<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The public navigation on a phone.
 *
 * On a wide screen the navigation is the row of links beside the logo. On a phone
 * the same markup is a sheet, and these tests hold the pieces that make it one:
 * a head of its own with the control that closes it, the links as rows with the
 * current page marked, the language switch at the foot, the bell outside it, and
 * a page behind it that cannot scroll.
 *
 * A browser is what proves the shape; these hold the parts and the rules the shape
 * depends on, so a later change cannot quietly drop one of them.
 */
class PhoneDrawerTest extends TestCase
{
    use RefreshDatabase, Support;

    public function test_the_drawer_carries_its_own_head_and_close_control(): void
    {
        $this->makeSettings();
        $student = $this->makeUser('student');

        $page = $this->actingAs($student)->get('/')->assertOk();

        $page->assertSee('nav-sheet__head', false);
        $page->assertSee('data-nav-close', false);
        $page->assertSee('nav-sheet__close', false);
        $page->assertSee(__('web.closeMenu'));
        $page->assertSee('nav-backdrop', false);
    }

    public function test_the_menu_button_says_what_it_opens(): void
    {
        $this->makeSettings();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/class="navbar-toggle"[^>]*aria-controls="nav"[^>]*aria-expanded="false"/',
            $html
        );
        $this->assertStringContainsString(__('web.openMenu'), $html);
    }

    public function test_the_current_page_is_marked_in_the_menu(): void
    {
        $this->makeSettings();

        $contact = $this->get('/contact')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<li class="is-active">\s*<a href="[^"]*contact"[^>]*aria-current="page"/', $contact);

        // the home page marks itself, and only itself
        $home = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($home, 'aria-current="page"'));
    }

    public function test_the_language_switch_is_the_last_row_of_the_list(): void
    {
        $this->makeSettings();
        $student = $this->makeUser('student');

        $html = $this->actingAs($student)->get('/')->assertOk()->getContent();

        $lang = strpos($html, 'nav-lang');
        $this->assertNotFalse($lang);

        // it sits after the last of the navigation rows, not among them
        $this->assertGreaterThan(strpos($html, 'nav-signout'), $lang);
    }

    /**
     * The bell is rendered twice on the public header, and the drawer's copy must
     * never be the one a phone shows: the same notice offered in two places, one
     * of them behind a drawer, is how a control ends up in the wrong place.
     */
    public function test_the_bell_is_outside_the_drawer_on_a_phone(): void
    {
        $sheet = file_get_contents(public_path('css/nav-sheet.css'));
        $bell = file_get_contents(public_path('css/notifications.css'));

        // the sheet hides the row's copy
        $this->assertMatchesRegularExpression(
            '/#header #nav \.main-menu > li\.notification-nav-item\s*\{\s*display:\s*none;/',
            $sheet
        );

        // and the row's arrangement is bounded to a wide screen, so it cannot
        // outrank that hide the way it did when it was written unbounded
        $this->assertMatchesRegularExpression(
            '/@media \(min-width: 992px\) \{\s*#header #nav \.notification-nav-item/',
            $bell
        );
    }

    /**
     * The header carries a z-index, so it is a stacking context: a dim layer
     * outside it painted over the sheet, which greyed the sheet and swallowed
     * every tap on it. The layer lives inside the header, below the sheet.
     */
    public function test_the_dim_layer_sits_under_the_sheet_and_inside_the_header(): void
    {
        $this->makeSettings();
        $html = $this->get('/')->assertOk()->getContent();

        $header = strpos($html, '<header id="header"');
        $backdrop = strpos($html, 'data-nav-backdrop');
        $close = strpos($html, '</header>');

        $this->assertNotFalse($header);
        $this->assertNotFalse($backdrop);
        $this->assertTrue($backdrop > $header && $backdrop < $close, 'the dim layer lives inside the header, beside the sheet');

        $css = file_get_contents(public_path('css/nav-sheet.css'));

        preg_match('/\.nav-backdrop \{[^}]*z-index:\s*(\d+)/s', $css, $back);
        preg_match('/#header #nav \{[^}]*z-index:\s*(\d+)/s', $css, $sheet);

        $this->assertArrayHasKey(1, $back);
        $this->assertArrayHasKey(1, $sheet);
        $this->assertLessThan((int) $sheet[1], (int) $back[1], 'the dim layer is under the sheet, not over it');

        // and the sheet is opaque, so nothing tints it
        $this->assertMatchesRegularExpression('/#header #nav \{[^}]*background-color:\s*#FFFFFF/i', $css);
    }

    public function test_the_page_behind_the_drawer_cannot_scroll(): void
    {
        $sheet = file_get_contents(public_path('css/nav-sheet.css'));
        $script = file_get_contents(public_path('js/nav-sheet.js'));

        $this->assertMatchesRegularExpression('/body\.nav-open\s*\{\s*overflow:\s*hidden;/', $sheet);
        $this->assertStringContainsString("classList.toggle('nav-open'", $script);
        $this->assertStringContainsString('Escape', $script, 'a sheet a keyboard opened can be closed from the keyboard');
    }

    public function test_the_drawer_s_own_files_are_linked_with_a_version(): void
    {
        $this->makeSettings();
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/css\/nav-sheet\.css\?v=\d+/', $html);
        $this->assertMatchesRegularExpression('/js\/nav-sheet\.js\?v=\d+/', $html);
    }

    /**
     * The panel is moved into the body the first time it opens, so a lookup inside
     * the menu found nothing afterwards: the panel opened once and could not be
     * closed. It is found by the id its button points at instead.
     */
    public function test_the_panel_is_found_after_it_is_moved(): void
    {
        $script = file_get_contents(public_path('js/notification-menu.js'));

        $this->assertStringContainsString("getAttribute('aria-controls')", $script);
        $this->assertStringContainsString('document.getElementById(id)', $script);
    }

    public function test_the_panel_is_a_sheet_on_a_phone(): void
    {
        $css = file_get_contents(public_path('css/notifications.css'));
        $script = file_get_contents(public_path('js/notification-menu.js'));

        // the phone block sizes the panel to the screen rather than to a card
        $this->assertMatchesRegularExpression(
            '/@media \(max-width: 767px\) \{.*?\.notification-panel \{.*?inset-inline: 12px;.*?max-inline-size: none;/s',
            $css
        );

        // and the script keeps the wide screen's anchoring for wide screens only
        $this->assertStringContainsString('PHONE_WIDTH', $script);
        $this->assertStringContainsString('notification-open', $script);
    }
}
