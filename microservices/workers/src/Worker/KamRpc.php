<?php

namespace Worker;

use Ivoz\Core\Domain\RegisterCommandTrait;
use Ivoz\Core\Domain\RequestId;
use Ivoz\Core\Domain\Service\DomainEventPublisher;
use Ivoz\Kam\Domain\Job\RpcJobQueueInterface;
use Ivoz\Kam\Domain\Service\RpcJob\SendPendingReloads;
use Monolog\Logger;
use Symfony\Component\HttpFoundation\Response;

class KamRpc
{
    use RegisterCommandTrait;

    public function __construct(
        DomainEventPublisher $eventPublisher,
        RequestId $requestId,
        private RpcJobQueueInterface $queue,
        private SendPendingReloads $sendPendingReloads,
        private Logger $logger
    ) {
        $this->eventPublisher = $eventPublisher;
        $this->requestId = $requestId;
    }

    public function send(): Response
    {
        try {
            $this->registerCommand('Worker', 'rpc::batch');

            if (!$this->queue->waitForPendingJob()) {
                return new Response('');
            }

            $this->sendPendingReloads->execute();
        } catch (\Throwable $e) {
            $this->logger->error(
                $e->getMessage()
            );

            return new Response('', Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return new Response('');
    }
}
