<?php

use Ivoz\Core\Domain\RegisterCommandTrait;
use Ivoz\Core\Domain\RequestId;
use Ivoz\Core\Domain\Service\DomainEventPublisher;
use Ivoz\Kam\Domain\Service\RpcReload\SendPendingRpcReloads;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;

class KamailioReloadController
{
    use RegisterCommandTrait;

    public function __construct(
        private SendPendingRpcReloads $sendPendingRpcReloads,
        private LoggerInterface $logger,
        DomainEventPublisher $eventPublisher,
        RequestId $requestId
    ) {
        $this->eventPublisher = $eventPublisher;
        $this->requestId = $requestId;
    }

    public function indexAction(): Response
    {
        try {
            $this->registerCommand('Scheduler', 'kamailioReloads');
            $this->sendPendingRpcReloads->execute();
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new Response(
                $e->getMessage() . "\n",
                500
            );
        }

        return new Response("Kamailio reloads done!\n", 200);
    }
}
