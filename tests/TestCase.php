<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /**
     * How the breach-password service answers during this test.
     *
     * @var callable
     */
    protected $breachServiceReply;

    protected function setUp(): void
    {
        parent::setUp();

        // Registration asks the Pwned Passwords range service about the chosen
        // password, and a test must never depend on the network or on a third
        // party being up. Every test answers that call here, with an empty range
        // (no known breach) unless it says otherwise through
        // fakeBreachService() or breakBreachService().
        $this->breachServiceReply = function () {
            return Http::response('', 200);
        };

        Http::fake([
            'api.pwnedpasswords.com/*' => function () {
                return call_user_func($this->breachServiceReply);
            },
        ]);
    }

    /**
     * Answer the breach service with this reply instead of an empty range.
     */
    protected function fakeBreachService(string $body = '', int $status = 200): void
    {
        $this->breachServiceReply = function () use ($body, $status) {
            return Http::response($body, $status);
        };
    }

    /**
     * Make the breach service unreachable, the way a dropped connection or a
     * timed out request reaches the rule.
     */
    protected function breakBreachService(): void
    {
        $this->breachServiceReply = function () {
            throw new ConnectionException('The breach service is unreachable.');
        };
    }
}
