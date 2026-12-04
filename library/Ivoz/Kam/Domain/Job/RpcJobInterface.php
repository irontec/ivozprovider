<?php

namespace Ivoz\Kam\Domain\Job;

/**
 * Enqueues a parameterless Kamailio reload.
 *
 * Reloads are not sent right away: SendPendingRpcReloads sends them periodically, once per
 * (proxy, method), and retries the failed ones on its next run.
 */
interface RpcJobInterface
{
    public const CHANNEL = 'RpcCall';

    public function send(string $method): void;
}
