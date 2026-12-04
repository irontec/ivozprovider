<?php

namespace Ivoz\Kam\Domain\Service\RpcReload;

use Ivoz\Kam\Domain\Job\RpcReloadQueueInterface;
use Ivoz\Kam\Domain\Service\RpcReloadSenderInterface;
use Psr\Log\LoggerInterface;

/**
 * Sends the Kamailio reloads enqueued since the previous run.
 */
class SendPendingRpcReloads
{
    public function __construct(
        private RpcReloadQueueInterface $queue,
        private RpcReloadSenderInterface $sender,
        private LoggerInterface $logger
    ) {
    }

    public function execute(): void
    {
        // A batch left behind by an interrupted run goes first: claiming a new one would
        // overwrite it.
        $this->sendBatch(
            $this->queue->resumeInterrupted()
        );

        $this->sendBatch(
            $this->queue->claimPending()
        );
    }

    /**
     * @param array<int, string> $rawEntries
     */
    private function sendBatch(array $rawEntries): void
    {
        if (empty($rawEntries)) {
            return;
        }

        // One reload per (proxy, method), however many times it was enqueued
        $reloads = [];
        foreach ($rawEntries as $rawEntry) {
            $reload = $this->parse($rawEntry);
            if (is_null($reload)) {
                $this->logger->error(
                    '[KAM-RPC] Dropping malformed reload: ' . $rawEntry
                );
                continue;
            }

            $key = implode(':', $reload);
            $reloads[$key] = [$reload, $rawEntry];
        }

        $failed = [];
        foreach ($reloads as [$reload, $rawEntry]) {
            try {
                $this->sender->send(
                    $reload['rpcEntity'],
                    $reload['rpcPort'],
                    $reload['rpcMethod']
                );
            } catch (\Exception $e) {
                $this->logger->error(sprintf(
                    '[KAM-RPC] %s to %s failed, retrying on next run: %s',
                    $reload['rpcMethod'],
                    $reload['rpcEntity'],
                    $e->getMessage()
                ));
                $failed[] = $rawEntry;
            }
        }

        // Requeue before releasing: if interrupted in between, a reload is sent twice
        // rather than lost.
        if (!empty($failed)) {
            $this->queue->requeue($failed);
        }
        $this->queue->release();
    }

    /**
     * @return array{rpcEntity: string, rpcPort: int, rpcMethod: string}|null
     */
    private function parse(string $rawEntry): ?array
    {
        try {
            $data = json_decode($rawEntry, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        if (!is_array($data)) {
            return null;
        }
        if (!is_string($data['rpcEntity'] ?? null)) {
            return null;
        }
        if (!is_int($data['rpcPort'] ?? null)) {
            return null;
        }
        if (!is_string($data['rpcMethod'] ?? null)) {
            return null;
        }

        return [
            'rpcEntity' => $data['rpcEntity'],
            'rpcPort' => $data['rpcPort'],
            'rpcMethod' => $data['rpcMethod'],
        ];
    }
}
