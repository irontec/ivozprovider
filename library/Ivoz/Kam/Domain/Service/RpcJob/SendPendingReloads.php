<?php

declare(strict_types=1);

namespace Ivoz\Kam\Domain\Service\RpcJob;

use Ivoz\Kam\Domain\Job\RpcJobBatch;
use Ivoz\Kam\Domain\Job\RpcJobQueueInterface;
use Ivoz\Kam\Domain\Service\RpcReloadSenderInterface;
use Psr\Log\LoggerInterface;

class SendPendingReloads
{
    public function __construct(
        private RpcJobQueueInterface $queue,
        private RpcReloadSenderInterface $sender,
        private LoggerInterface $logger
    ) {
    }

    public function execute(): void
    {
        $batch = RpcJobBatch::fromPayloads(
            $this->queue->claimPendingJobs()
        );

        foreach ($batch->getDiscardedPayloads() as $payload) {
            $this->logger->error(sprintf(
                '[KAM-RPC] Discarded unexpected job %s',
                $payload
            ));
        }

        foreach ($batch->getJobs() as $job) {
            $sent = $this->sender->send(
                $job['rpcEntity'],
                $job['rpcPort'],
                $job['rpcMethod']
            );

            if (!$sent) {
                $this->queue->requeue($job);
            }
        }

        $this->queue->release();
    }
}
