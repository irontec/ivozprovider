<?php

namespace spec\Ivoz\Kam\Domain\Service\RpcReload;

use Ivoz\Kam\Domain\Job\RpcReloadQueueInterface;
use Ivoz\Kam\Domain\Service\RpcReload\SendPendingRpcReloads;
use Ivoz\Kam\Domain\Service\RpcReloadSenderInterface;
use PhpSpec\Exception\Example\FailureException;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use Psr\Log\LoggerInterface;

class SendPendingRpcReloadsSpec extends ObjectBehavior
{
    public const TRUNKS = 'Ivoz\Provider\Domain\Model\ProxyTrunk\ProxyTrunk';
    public const USERS = 'Ivoz\Provider\Domain\Model\ProxyUser\ProxyUser';

    protected $queue;
    protected $sender;

    public function let(
        RpcReloadQueueInterface $queue,
        RpcReloadSenderInterface $sender,
        LoggerInterface $logger
    ) {
        $this->queue = $queue;
        $this->sender = $sender;

        $this->beConstructedWith(
            $queue,
            $sender,
            $logger
        );

        $noop = function () {
        };

        $this->queue->resumeInterrupted()->willReturn([]);
        $this->queue->claimPending()->willReturn([]);
        $this->queue->requeue(Argument::any())->will($noop);
        $this->queue->release()->will($noop);
        $this->sender->send(Argument::cetera())->will($noop);
    }

    public function it_is_initializable()
    {
        $this->shouldHaveType(SendPendingRpcReloads::class);
    }

    public function it_sends_each_pending_reload_and_releases_the_batch()
    {
        $this->queue->claimPending()->willReturn([
            $this->entry(self::TRUNKS, 8001, 'permissions.addressReload'),
            $this->entry(self::USERS, 8000, 'domain.reload'),
        ]);

        $this->execute();

        $this->sender
            ->send(self::TRUNKS, 8001, 'permissions.addressReload')
            ->shouldHaveBeenCalledOnce();
        $this->sender
            ->send(self::USERS, 8000, 'domain.reload')
            ->shouldHaveBeenCalledOnce();
        $this->queue
            ->release()
            ->shouldHaveBeenCalledOnce();
    }

    public function it_sends_each_reload_once_however_many_times_it_was_enqueued()
    {
        $this->queue->claimPending()->willReturn(array_merge(
            array_fill(0, 2000, $this->entry(self::TRUNKS, 8001, 'permissions.addressReload')),
            [
                $this->entry(self::USERS, 8000, 'permissions.addressReload'),
                $this->entry(self::USERS, 8000, 'permissions.addressReload'),
            ]
        ));

        $this->execute();

        $this->sender
            ->send(self::TRUNKS, 8001, 'permissions.addressReload')
            ->shouldHaveBeenCalledOnce();
        $this->sender
            ->send(self::USERS, 8000, 'permissions.addressReload')
            ->shouldHaveBeenCalledOnce();
    }

    public function it_requeues_the_failed_reloads_once_and_sends_the_rest()
    {
        $failing = $this->entry(self::TRUNKS, 8001, 'lcr.reload');
        $this->queue->claimPending()->willReturn([
            $failing,
            $failing,
            $this->entry(self::USERS, 8000, 'domain.reload'),
        ]);
        $this->sender
            ->send(self::TRUNKS, 8001, 'lcr.reload')
            ->willThrow(new \RuntimeException('timed out'));

        $this->execute();

        $this->sender
            ->send(self::USERS, 8000, 'domain.reload')
            ->shouldHaveBeenCalledOnce();
        $this->queue
            ->requeue([$failing])
            ->shouldHaveBeenCalledOnce();
        $this->queue
            ->release()
            ->shouldHaveBeenCalledOnce();
    }

    public function it_requeues_nothing_when_every_reload_succeeds()
    {
        $this->queue->claimPending()->willReturn([
            $this->entry(self::USERS, 8000, 'domain.reload'),
        ]);

        $this->execute();

        $this->queue
            ->requeue(Argument::that(fn ($entries) => !empty($entries)))
            ->shouldNotHaveBeenCalled();
    }

    public function it_finishes_an_interrupted_batch_before_claiming_a_new_one()
    {
        $calls = [];
        $this->queue->resumeInterrupted()->will(function () use (&$calls) {
            $calls[] = 'resume';
            return [
                json_encode([
                    'rpcEntity' => SendPendingRpcReloadsSpec::TRUNKS,
                    'rpcPort' => 8001,
                    'rpcMethod' => 'dispatcher.reload',
                ]),
            ];
        });
        $this->sender->send(Argument::cetera())->will(function ($args) use (&$calls) {
            $calls[] = 'send ' . $args[2];
        });
        $this->queue->release()->will(function () use (&$calls) {
            $calls[] = 'release';
        });
        $this->queue->claimPending()->will(function () use (&$calls) {
            $calls[] = 'claim';
            return [
                json_encode([
                    'rpcEntity' => SendPendingRpcReloadsSpec::USERS,
                    'rpcPort' => 8000,
                    'rpcMethod' => 'domain.reload',
                ]),
            ];
        });

        $this->execute();

        $expected = [
            'resume',
            'send dispatcher.reload',
            'release',
            'claim',
            'send domain.reload',
            'release',
        ];

        if ($calls !== $expected) {
            throw new FailureException(
                'Unexpected call order: ' . implode(', ', $calls)
            );
        }
    }

    public function it_drops_malformed_entries_and_sends_the_rest()
    {
        $this->queue->claimPending()->willReturn([
            'not json',
            json_encode(['rpcEntity' => self::TRUNKS, 'rpcPort' => 8001]),
            json_encode(['rpcEntity' => self::TRUNKS, 'rpcPort' => '8001', 'rpcMethod' => 'lcr.reload']),
            $this->entry(self::USERS, 8000, 'domain.reload'),
        ]);

        $this->execute();

        $this->sender
            ->send(Argument::cetera())
            ->shouldHaveBeenCalledOnce();
        $this->sender
            ->send(self::USERS, 8000, 'domain.reload')
            ->shouldHaveBeenCalledOnce();
        $this->queue
            ->requeue(Argument::that(fn ($entries) => !empty($entries)))
            ->shouldNotHaveBeenCalled();
        $this->queue
            ->release()
            ->shouldHaveBeenCalledOnce();
    }

    private function entry(string $rpcEntity, int $rpcPort, string $rpcMethod): string
    {
        return json_encode([
            'rpcEntity' => $rpcEntity,
            'rpcPort' => $rpcPort,
            'rpcMethod' => $rpcMethod,
        ]);
    }
}
