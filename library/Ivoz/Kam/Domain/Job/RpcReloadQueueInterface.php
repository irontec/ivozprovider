<?php

namespace Ivoz\Kam\Domain\Job;

/**
 * Pending Kamailio reloads, as enqueued by RpcJobInterface::send().
 *
 * A batch is claimed, sent and then released. Whatever is enqueued meanwhile lands in a new
 * batch for the next run, and a batch that was claimed but never released (the run was
 * interrupted) is handed back by resumeInterrupted().
 */
interface RpcReloadQueueInterface
{
    public const PROCESSING_KEY = RpcJobInterface::CHANNEL . ':processing';

    /**
     * Raw entries of a batch claimed by a previous run that never released it.
     *
     * @return array<int, string>
     */
    public function resumeInterrupted(): array;

    /**
     * Atomically take every pending entry as the current batch and return its raw entries.
     *
     * Must only be called once the previous batch has been released.
     *
     * @return array<int, string>
     */
    public function claimPending(): array;

    /**
     * Append raw entries back to the pending queue, for the next run.
     *
     * @param array<int, string> $rawEntries
     */
    public function requeue(array $rawEntries): void;

    /**
     * Forget the current batch.
     */
    public function release(): void;
}
