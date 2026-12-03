<?php

namespace Ivoz\Kam\Domain\Service;

interface RpcReloadSenderInterface
{
    public function send(string $proxyEntity, int $port, string $method): bool;
}
