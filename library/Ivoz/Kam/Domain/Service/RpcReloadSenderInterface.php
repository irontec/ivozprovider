<?php

namespace Ivoz\Kam\Domain\Service;

interface RpcReloadSenderInterface
{
    /**
     * Send a parameterless RPC reload to the main address of the given proxy.
     *
     * @param string $rpcEntity ProxyTrunk or ProxyUser class name
     *
     * @throws \Exception when the proxy is unknown or unreachable, does not answer in time
     *                    or answers with an RPC error
     */
    public function send(string $rpcEntity, int $rpcPort, string $rpcMethod): void;
}
