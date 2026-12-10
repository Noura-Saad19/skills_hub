<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A save started from a dialog holds the dialog open until the request ends.
 *
 * The behaviour is a browser's: it is a key press, a backdrop click and a set of
 * buttons being disabled and put back. PHPUnit can see none of that, so these
 * assertions pin the decisions in the shipped script, in the same way the
 * waiting-state test does, and the browser check covers the rest.
 */
class ModalBusyGuardTest extends TestCase
{
    use RefreshDatabase, Support;

    private function script(): string
    {
        $path = public_path('js/form-busy.js');

        $this->assertFileExists($path, 'the waiting script is missing from public/js');

        return file_get_contents($path);
    }

    public function test_the_guard_holds_the_dialog_until_the_request_ends(): void
    {
        $js = $this->script();

        // the theme's own dismissal events are blocked while a save is in flight
        $this->assertStringContainsString('hide.bs.modal.skillsBusy', $js);
        $this->assertStringContainsString("event.key === 'Escape'", $js);
        $this->assertStringContainsString('data-busy-locked', $js);

        // the close and cancel controls are disabled, and told so out loud
        $this->assertStringContainsString('aria-disabled', $js);
        $this->assertStringContainsString('modal.querySelectorAll(DISMISS)', $js);

        // everything is put back, including when the timer gives up on a request
        $this->assertStringContainsString('item.element.disabled = item.wasDisabled', $js);
        $this->assertStringContainsString('unlockModal(entry)', $js);
        $this->assertStringContainsString('window.setTimeout', $js);
        $this->assertStringContainsString('stop(form);', $js);
    }

    public function test_a_full_page_form_blocks_its_way_out_while_it_saves(): void
    {
        $js = $this->script();

        $this->assertStringContainsString("querySelectorAll('[data-busy-block]')", $js);
        $this->assertStringContainsString('blockNavigation(entry)', $js);
        $this->assertStringContainsString('unblockNavigation(entry)', $js);
        $this->assertStringContainsString('is-busy-blocked', $js);
        $this->assertStringContainsString("setAttribute('aria-disabled', 'true')", $js);
        // the click is refused rather than followed
        $this->assertStringContainsString('event.preventDefault()', $js);
    }

    public function test_the_back_control_on_the_full_page_forms_is_marked(): void
    {
        // the admin create page is for a super admin
        $admin = $this->makeUser('superadmin');

        foreach (['/dashboard/admins/create', '/dashboard/exams/create'] as $url) {
            $page = $this->actingAs($admin)->get($url)->assertOk();
            $page->assertSee('data-busy-block', false);
        }
    }

    public function test_the_controls_it_locks_are_plain_buttons(): void
    {
        $admin = $this->makeUser('admin');

        $page = $this->actingAs($admin)->get('/dashboard/skills')->assertOk();

        // a button, not a link or a submit: disabling it cannot send anything
        $page->assertSee('<button type="button" class="close" data-dismiss="modal"', false);
        $page->assertSee('data-dismiss="modal"', false);
    }
}
