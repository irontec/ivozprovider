<?php

namespace Ivoz\Kam\Domain\Job;

interface RpcJobInterface
{
    public const CHANNEL = 'RpcCall';

    public function send(string $method): void;
}
