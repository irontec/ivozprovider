<?php

declare(strict_types=1);

namespace Ivoz\Kam\Infrastructure\Redis\Job;

use Ivoz\Core\Infrastructure\Persistence\Redis\RedisMasterFactory;
use Ivoz\Kam\Domain\Job\RpcJobInterface;
use Ivoz\Kam\Domain\Job\RpcJobQueueInterface;
use Psr\Log\LoggerInterface;

class RpcJobQueue implements RpcJobQueueInterface
{
    private const PROCESSING_KEY_PREFIX = RpcJobInterface::CHANNEL . ':processing:';
    private const LEGACY_RETRY_CHANNEL = 'RpcCallRetryOnError';
    private const SCAN_COUNT = 100;
    private const READ_TIMEOUT_MARGIN_SECONDS = 1;

    private string $processingKey;
    private string $claimKey;

    public function __construct(
        private RedisMasterFactory $redisMasterFactory,
        private int $redisDb,
        private int $redisTimeout,
        private LoggerInterface $logger
    ) {
        $this->processingKey = self::PROCESSING_KEY_PREFIX . gethostname() . '-' . getmypid();
        $this->claimKey = $this->processingKey . ':claim';
    }

    public function waitForPendingJob(): bool
    {
        $redis = $this->redisMasterFactory->create($this->redisDb);

        try {
            if ($this->findOrphanBatches($redis) !== []) {
                return true;
            }

            /** @psalm-suppress InvalidArgument */
            $redis->setOption(
                \Redis::OPT_READ_TIMEOUT,
                (string) ($this->redisTimeout + self::READ_TIMEOUT_MARGIN_SECONDS)
            );
            $rotatedJob = $redis->brpoplpush(
                RpcJobInterface::CHANNEL,
                RpcJobInterface::CHANNEL,
                $this->redisTimeout
            );
        } finally {
            $redis->close();
        }

        return $rotatedJob !== false;
    }

    public function claimPendingJobs(): array
    {
        $redis = $this->redisMasterFactory->create($this->redisDb);

        try {
            $this->claimQueue($redis);
            $this->claimBatch($redis, self::LEGACY_RETRY_CHANNEL);
            foreach ($this->findOrphanBatches($redis) as $orphanKey) {
                $this->claimBatch($redis, $orphanKey);
            }

            /** @var list<string>|false $payloads */
            $payloads = $redis->lRange($this->processingKey, 0, -1);
        } finally {
            $redis->close();
        }

        return is_array($payloads)
            ? $payloads
            : [];
    }

    public function requeue(array $job): void
    {
        $redis = $this->redisMasterFactory->create($this->redisDb);

        try {
            $redis->rPush(
                RpcJobInterface::CHANNEL,
                \json_encode($job, JSON_THROW_ON_ERROR)
            );
        } finally {
            $redis->close();
        }
    }

    public function release(): void
    {
        $redis = $this->redisMasterFactory->create($this->redisDb);

        try {
            $redis->del($this->processingKey);
        } finally {
            $redis->close();
        }
    }

    private function claimQueue(\Redis $redis): void
    {
        $claimed = $redis->rename(RpcJobInterface::CHANNEL, $this->processingKey);
        if ($claimed) {
            return;
        }

        $this->logger->info('[KAM-RPC] No queued jobs to claim: queue empty or taken by another worker');
    }

    /**
     * @return list<string>
     */
    private function findOrphanBatches(\Redis $redis): array
    {
        $orphanKeys = [];
        $iterator = null;

        do {
            /** @var array<string>|false $keys */
            $keys = $redis->scan($iterator, self::PROCESSING_KEY_PREFIX . '*', self::SCAN_COUNT);
            foreach ($keys ?: [] as $key) {
                $isOwn = $key === $this->processingKey || $key === $this->claimKey;
                if ($isOwn) {
                    continue;
                }

                $orphanKeys[] = $key;
            }
        } while ($iterator > 0);

        return $orphanKeys;
    }

    private function claimBatch(\Redis $redis, string $key): void
    {
        $claimed = $redis->rename($key, $this->claimKey);
        if (!$claimed) {
            return;
        }

        /** @var list<string>|false $payloads */
        $payloads = $redis->lRange($this->claimKey, 0, -1);
        foreach ($payloads ?: [] as $payload) {
            $redis->rPush($this->processingKey, $payload);
        }
        $redis->del($this->claimKey);

        $this->logger->info(sprintf(
            '[KAM-RPC] Recovered %d pending jobs from %s',
            count($payloads ?: []),
            $key
        ));
    }
}
