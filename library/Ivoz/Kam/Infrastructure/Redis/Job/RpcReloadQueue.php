<?php

namespace Ivoz\Kam\Infrastructure\Redis\Job;

use Ivoz\Core\Infrastructure\Persistence\Redis\RedisMasterFactory;
use Ivoz\Kam\Domain\Job\RpcJobInterface;
use Ivoz\Kam\Domain\Job\RpcReloadQueueInterface;

/**
 * The batch being sent lives in its own list: renaming the pending one is atomic, so
 * producers keep pushing to a fresh list meanwhile, and an interrupted run leaves its batch
 * behind for the next one.
 */
class RpcReloadQueue implements RpcReloadQueueInterface
{
    public function __construct(
        private RedisMasterFactory $redisMasterFactory,
        private int $redisDb
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function resumeInterrupted(): array
    {
        $redis = $this->redisMasterFactory->create($this->redisDb);

        try {
            return $this->readBatch($redis);
        } finally {
            $redis->close();
        }
    }

    /**
     * @return array<int, string>
     */
    public function claimPending(): array
    {
        $redis = $this->redisMasterFactory->create($this->redisDb);

        try {
            // RENAME fails on a missing key. There is a single consumer, and producers only
            // ever create the key, so it cannot vanish between both commands.
            if (!$redis->exists(RpcJobInterface::CHANNEL)) {
                return [];
            }

            $renamed = $redis->rename(
                RpcJobInterface::CHANNEL,
                self::PROCESSING_KEY
            );

            if (!$renamed) {
                throw new \RuntimeException(
                    'Unable to claim ' . RpcJobInterface::CHANNEL . ' as ' . self::PROCESSING_KEY
                );
            }

            return $this->readBatch($redis);
        } finally {
            $redis->close();
        }
    }

    /**
     * @param array<int, string> $rawEntries
     */
    public function requeue(array $rawEntries): void
    {
        if (empty($rawEntries)) {
            return;
        }

        $redis = $this->redisMasterFactory->create($this->redisDb);

        try {
            $redis->rPush(
                RpcJobInterface::CHANNEL,
                ...$rawEntries
            );
        } finally {
            $redis->close();
        }
    }

    public function release(): void
    {
        $redis = $this->redisMasterFactory->create($this->redisDb);

        try {
            $redis->del(self::PROCESSING_KEY);
        } finally {
            $redis->close();
        }
    }

    /**
     * @return array<int, string>
     */
    private function readBatch(\Redis $redis): array
    {
        /** @var array<int, string>|false $entries */
        $entries = $redis->lRange(
            self::PROCESSING_KEY,
            0,
            -1
        );

        return is_array($entries)
            ? $entries
            : [];
    }
}
