<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The waiting state has two halves that no PHP test can exercise on its own: the
 * script that owns it and the stylesheet that draws it. These assertions pin the
 * decisions that were asked for by name, so a later edit cannot quietly bring
 * back a fixed-guess timer, a spinner injected from JavaScript, or a rotation
 * that keeps going for someone who asked for less motion.
 */
class WaitingStateAssetsTest extends TestCase
{
    private function asset(string $path): string
    {
        $full = public_path($path);

        $this->assertFileExists($full, $path . ' is missing from public/');

        return file_get_contents($full);
    }

    public function test_the_script_holds_the_guard_and_announces_the_wait(): void
    {
        $js = $this->asset('js/form-busy.js');

        // announced, not silent: aria-busy on the form and a polite status line
        $this->assertStringContainsString("setAttribute('aria-busy', 'true')", $js);
        $this->assertStringContainsString("removeAttribute('aria-busy')", $js);
        $this->assertStringContainsString("setAttribute('aria-live', 'polite')", $js);
        $this->assertStringContainsString("setAttribute('role', 'status')", $js);
        $this->assertStringContainsString('data-msg-busy', $js);

        // focus is moved, not dropped, when the focused button is disabled
        $this->assertStringContainsString('document.activeElement', $js);
        $this->assertStringContainsString('.focus()', $js);

        // the guard ends on a real end of the request, not on a guess
        $this->assertStringContainsString("addEventListener('pageshow'", $js);
        $this->assertStringContainsString("addEventListener('offline'", $js);

        // no unload handler: registering one keeps Firefox and Safari from
        // caching the page in the first place
        $this->assertStringNotContainsString("'unload'", $js);
        $this->assertStringNotContainsString('"unload"', $js);

        // the last-resort timer is far past a slow answer
        preg_match('/RELEASE_AFTER_MS\s*=\s*(\d+)/', $js, $m);
        $this->assertNotEmpty($m, 'the release timer constant is gone');
        $this->assertGreaterThanOrEqual(120000, (int) $m[1], 'the release timer is back to guessing at a slow request');

        // nothing is injected from JavaScript: the rules live in the stylesheet
        $this->assertStringNotContainsString('createElement(\'style\')', $js);
        $this->assertStringNotContainsString('styleSheet', $js);
    }

    public function test_the_stylesheet_draws_it_and_respects_reduced_motion(): void
    {
        $css = $this->asset('css/form-busy.css');

        $this->assertStringContainsString('.form-busy-spinner', $css);
        $this->assertStringContainsString('@keyframes', $css);
        $this->assertMatchesRegularExpression(
            '/@media\s*\(prefers-reduced-motion:\s*reduce\)\s*\{[^}]*animation:\s*none/s',
            $css,
            'reduced motion must stop the rotation, not slow it'
        );
        $this->assertStringNotContainsString('animation-duration', $css);
    }
}
