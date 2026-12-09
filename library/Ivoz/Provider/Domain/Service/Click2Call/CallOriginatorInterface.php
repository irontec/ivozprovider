<?php

declare(strict_types=1);

namespace Ivoz\Provider\Domain\Service\Click2Call;

interface CallOriginatorInterface
{
    /**
     * Queues the call in the application server at $host
     *
     * @param float $deadline unix timestamp (as microtime(true)) after which
     *                        the call must not be sent anymore
     *
     * @throws Click2CallTimeoutException when $deadline is reached before sending the call
     * @throws \RuntimeException on any other failure
     */
    public function originate(string $host, Click2CallOriginate $originate, float $deadline): void;
}
