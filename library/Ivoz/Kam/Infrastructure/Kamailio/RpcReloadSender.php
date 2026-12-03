<?php

declare(strict_types=1);

namespace Ivoz\Kam\Infrastructure\Kamailio;

use Ivoz\Kam\Domain\Service\RpcReloadSenderInterface;
use Ivoz\Provider\Domain\Model\ProxyTrunk\ProxyTrunk;
use Ivoz\Provider\Domain\Model\ProxyTrunk\ProxyTrunkRepository;
use Ivoz\Provider\Domain\Model\ProxyUser\ProxyUser;
use Ivoz\Provider\Domain\Model\ProxyUser\ProxyUserRepository;
use Psr\Log\LoggerInterface;

class RpcReloadSender implements RpcReloadSenderInterface
{
    public function __construct(
        private ProxyTrunkRepository $proxyTrunkRepository,
        private ProxyUserRepository $proxyUserRepository,
        private LoggerInterface $logger,
        private int $rpcTimeout
    ) {
    }

    public function send(string $proxyEntity, int $port, string $method): bool
    {
        $repository = match ($proxyEntity) {
            ProxyTrunk::class => $this->proxyTrunkRepository,
            ProxyUser::class => $this->proxyUserRepository,
            default => null,
        };

        if ($repository === null) {
            $this->logger->error(sprintf(
                '[KAM-RPC] Dropped reload %s for unknown proxy entity %s',
                $method,
                $proxyEntity
            ));

            return true;
        }

        $serverIp = 'unknown';

        try {
            $server = $repository->getProxyMainAddress();
            $serverIp = (string) $server->getIp();
            $uri = sprintf(
                'http://%s:%d/%s',
                $serverIp,
                $port,
                $method
            );

            $this->logger->info(sprintf(
                '[KAM-RPC] About send a request to %s',
                $uri
            ));

            $client = RpcClient::factory(
                $uri,
                [
                    'connect_timeout' => $this->rpcTimeout,
                    'timeout' => $this->rpcTimeout,
                ]
            );

            /** @var \Graze\GuzzleHttp\JsonRpc\Message\Response $response */
            $response = $client->send(
                $client->request(1, $method, [])
            );

            if ($response->getRpcErrorCode()) {
                throw new \RuntimeException($response->getRpcErrorMessage());
            }
        } catch (\Throwable $e) {
            $this->logger->error(sprintf(
                '[KAM-RPC] Unable to send request %s to %s [%s:%d]: %s',
                $method,
                $proxyEntity,
                $serverIp,
                $port,
                $e->getMessage()
            ));

            return false;
        }

        return true;
    }
}
