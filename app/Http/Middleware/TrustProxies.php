<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * @var array<int, string>|string|null
     */
    protected $proxies;

    /**
     * The headers that should be used to detect proxies.
     *
     * What a proxy header is trusted for on this host: the four a plain reverse
     * proxy writes - the client address, the host, the port and the scheme -
     * and only from a proxy this application names in $proxies. With $proxies
     * left null nothing is trusted at all, which is the safe default: a request
     * that names its own forwarded address would otherwise decide the address a
     * rate limiter counts and an audit log records.
     *
     * HEADER_X_FORWARDED_AWS_ELB is deliberately not here. It is a different
     * header set for a load balancer that appends its own entry to the list, and
     * this site is not behind one; trusting it would let a client add an entry
     * that this application then believes. If the site ever moves behind a load
     * balancer, set $proxies to that balancer's addresses and add the set it
     * actually writes, rather than this one out of habit.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO;
}
