<?php

namespace Tests\Feature;

use App\Services\DemoClock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * The demo banner counts down to the next reset.
 *
 * The reset runs from the host's cron, so the application cannot know its phase.
 * It knows when the last reset finished, because the command writes that down,
 * and the countdown is that time plus the configured interval. With nothing
 * recorded it says nothing rather than a number that is not true.
 */
class DemoResetCountdownTest extends TestCase
{
    use RefreshDatabase, Support;

    private function demo(): void
    {
        config(['demo.enabled' => true, 'demo.reset_minutes' => 10]);
        Cache::flush();
    }

    public function test_the_countdown_counts_from_the_last_real_reset(): void
    {
        $this->demo();
        Cache::forever(DemoClock::LAST_RESET_KEY, now()->subMinutes(3)->toIso8601String());

        $seconds = DemoClock::secondsToNextReset();

        // seven of the ten minutes left, within the second it takes to ask
        $this->assertGreaterThanOrEqual(419, $seconds);
        $this->assertLessThanOrEqual(420, $seconds);
    }

    public function test_a_reset_that_is_due_reads_as_zero_rather_than_negative(): void
    {
        $this->demo();
        Cache::forever(DemoClock::LAST_RESET_KEY, now()->subMinutes(25)->toIso8601String());

        $this->assertSame(0, DemoClock::secondsToNextReset());
    }

    public function test_with_no_reset_recorded_there_is_no_countdown(): void
    {
        $this->demo();

        $this->assertNull(DemoClock::secondsToNextReset());
    }

    public function test_the_banner_prints_the_countdown_and_the_sentence_it_ticks(): void
    {
        $this->demo();
        Cache::forever(DemoClock::LAST_RESET_KEY, now()->subMinutes(3)->toIso8601String());
        $this->makeSettings();

        $page = $this->get('/')->assertOk();

        $page->assertSee('data-demo-countdown=', false);
        $page->assertSee('data-msg-due="'.e(__('web.demoResetDue')).'"', false);
        // the exact second depends on how long the request took, so the shape is
        // what is held: the sentence with a minutes:seconds clock in it
        $parts = explode(':time', __('web.demoResetCountdown', ['time' => ':time'], 'en'));
        $this->assertMatchesRegularExpression(
            '/'.preg_quote($parts[0], '/').'\d+:\d\d'.preg_quote($parts[1], '/').'/',
            $page->getContent()
        );
        $page->assertSee(asset('js/demo-countdown.js'), false);
    }

    public function test_the_banner_says_nothing_about_a_reset_before_one_has_run(): void
    {
        $this->demo();
        $this->makeSettings();

        $this->get('/')->assertOk()->assertDontSee('data-demo-countdown=', false);
    }

    public function test_the_command_records_the_reset_it_finished(): void
    {
        $this->app->instance('env', 'local');
        config(['demo.enabled' => true]);
        Cache::flush();

        $this->artisan('skills-hub:demo-reset')->assertExitCode(0);

        $this->assertNotNull(Cache::get(DemoClock::LAST_RESET_KEY));
    }
}
