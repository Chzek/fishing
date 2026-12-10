<?php

namespace Fishinglog\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Http\Middleware\TrustProxies as Middleware;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application (loopback + RFC1918 / Docker subnets by default).
     *
     * @var array<int, string>|string|null
     */
    protected $proxies;

    /**
     * Resolve configured trusted proxy IPs/CIDRs safely without defaulting to wildcard '*'.
     *
     * @return array<int, string>|string|null
     */
    protected function proxies(): array|string|null
    {
        $configured = trim((string) config('app.trusted_proxies', ''));

        if ($configured === '') {
            return ['127.0.0.1', '::1', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16'];
        }

        if ($configured === '*') {
            return '*';
        }

        return array_values(array_filter(array_map('trim', explode(',', $configured))));
    }

    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    protected $headers =
    Request::HEADER_X_FORWARDED_FOR |
    Request::HEADER_X_FORWARDED_HOST |
    Request::HEADER_X_FORWARDED_PORT |
    Request::HEADER_X_FORWARDED_PROTO |
    Request::HEADER_X_FORWARDED_AWS_ELB;
}
