<?php

declare(strict_types=1);

namespace Ivoz\Kam\Domain\Job;

/**
 * @phpstan-type RpcJob array{rpcEntity: string, rpcPort: int, rpcMethod: string}
 */
final class RpcJobBatch
{
    /** @var array<string, RpcJob> */
    private array $jobs = [];

    /** @var list<string> */
    private array $discardedPayloads = [];

    private function __construct()
    {
    }

    /**
     * @param iterable<string> $payloads
     */
    public static function fromPayloads(iterable $payloads): self
    {
        $batch = new self();
        foreach ($payloads as $payload) {
            $batch->add($payload);
        }

        return $batch;
    }

    /**
     * @return list<RpcJob>
     */
    public function getJobs(): array
    {
        return array_values($this->jobs);
    }

    /**
     * @return list<string>
     */
    public function getDiscardedPayloads(): array
    {
        return $this->discardedPayloads;
    }

    private function add(string $payload): void
    {
        $job = self::decode($payload);
        if ($job === null) {
            $this->discardedPayloads[] = $payload;

            return;
        }

        $key = $job['rpcEntity'] . '|' . $job['rpcPort'] . '|' . $job['rpcMethod'];
        $this->jobs[$key] ??= $job;
    }

    /**
     * @return RpcJob|null
     */
    private static function decode(string $payload): ?array
    {
        $data = json_decode($payload, true);
        if (!is_array($data)) {
            return null;
        }

        $isReloadJob = is_string($data['rpcEntity'] ?? null)
            && is_int($data['rpcPort'] ?? null)
            && is_string($data['rpcMethod'] ?? null);
        if (!$isReloadJob) {
            return null;
        }

        return [
            'rpcEntity' => $data['rpcEntity'],
            'rpcPort' => $data['rpcPort'],
            'rpcMethod' => $data['rpcMethod'],
        ];
    }
}
