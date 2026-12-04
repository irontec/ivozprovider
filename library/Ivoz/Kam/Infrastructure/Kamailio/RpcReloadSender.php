<?php

namespace Ivoz\Kam\Infrastructure\Kamailio;

use Graze\GuzzleHttp\JsonRpc\Message\Response;
use Ivoz\Kam\Domain\Service\RpcReloadSenderInterface;
use Ivoz\Provider\Domain\Model\ProxyTrunk\ProxyTrunk;
use Ivoz\Provider\Domain\Model\ProxyTrunk\ProxyTrunkInterface;
use Ivoz\Provider\Domain\Model\ProxyTrunk\ProxyTrunkRepository;
use Ivoz\Provider\Domain\Model\ProxyUser\ProxyUser;
use Ivoz\Provider\Domain\Model\ProxyUser\ProxyUserInterface;
use Ivoz\Provider\Domain\Model\ProxyUser\ProxyUserRepository;
use Psr\Log\LoggerInterface;

class RpcReloadSender implements RpcReloadSenderInterface
{
    public function __construct(
        private ProxyTrunkRepository $proxyTrunkRepository,
        private ProxyUserRepository $proxyUserRepository,
        private LoggerInterface $logger
    ) {
    }

    public function send(string $rpcEntity, int $rpcPort, string $rpcMethod): void
    {
        $proxyIp = $this
            ->getProxyMainAddress($rpcEntity)
            ->getIp();

        if (is_null($proxyIp)) {
            throw new \DomainException('No main address for ' . $rpcEntity);
        }

        $uri = sprintf(
            'http://%s:%d/%s',
            $proxyIp,
            $rpcPort,
            $rpcMethod
        );

        $this->logger->info(sprintf(
            '[KAM-RPC] Sending %s to %s',
            $rpcMethod,
            $uri
        ));

        // RpcClient::factory sets a timeout: a proxy that does not answer fails this reload
        // instead of hanging the run
        $client = RpcClient::factory($uri);
        $request = $client->request(1, $rpcMethod, []);

        /** @var Response $response */
        $response = $client->send($request);

        if ($response->getRpcErrorCode()) {
            throw new \RuntimeException(sprintf(
                '%s: %s',
                $uri,
                $response->getRpcErrorMessage()
            ));
        }
    }

    private function getProxyMainAddress(string $rpcEntity): ProxyTrunkInterface|ProxyUserInterface
    {
        return match ($rpcEntity) {
            ProxyTrunk::class => $this->proxyTrunkRepository->getProxyMainAddress(),
            ProxyUser::class => $this->proxyUserRepository->getProxyMainAddress(),
            default => throw new \DomainException('Unknown proxy ' . $rpcEntity),
        };
    }
}
