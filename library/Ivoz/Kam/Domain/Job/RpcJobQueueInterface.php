<?php

namespace Ivoz\Kam\Domain\Job;

interface RpcJobQueueInterface
{
    public function waitForPendingJob(): bool;

    /**
     * @return list<string>
     */
    public function claimPendingJobs(): array;

    /**
     * @param array{rpcEntity: string, rpcPort: int, rpcMethod: string} $job
     */
    public function requeue(array $job): void;

    public function release(): void;
}
