<?php

namespace spec\Ivoz\Kam\Domain\Service\RpcJob;

use Ivoz\Kam\Domain\Job\RpcJobQueueInterface;
use Ivoz\Kam\Domain\Service\RpcJob\SendPendingReloads;
use Ivoz\Kam\Domain\Service\RpcReloadSenderInterface;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use Psr\Log\LoggerInterface;

class SendPendingReloadsSpec extends ObjectBehavior
{
    private const TRUNKS_ADDRESS_RELOAD = '{"rpcEntity":"ProxyTrunk","rpcPort":8001,"rpcMethod":"permissions.addressReload"}';
    private const USERS_DOMAIN_RELOAD = '{"rpcEntity":"ProxyUser","rpcPort":8000,"rpcMethod":"domain.reload"}';

    protected $queue;
    protected $sender;
    protected $logger;

    function let(
        RpcJobQueueInterface $queue,
        RpcReloadSenderInterface $sender,
        LoggerInterface $logger
    ) {
        $this->queue = $queue;
        $this->sender = $sender;
        $this->logger = $logger;

        $this->beConstructedWith($queue, $sender, $logger);

        $noop = function () {
        };

        $queue->claimPendingJobs()->willReturn([]);
        $queue->requeue(Argument::any())->will($noop);
        $queue->release()->will($noop);
        $sender->send(Argument::cetera())->willReturn(true);
        $logger->error(Argument::cetera())->will($noop);
    }

    function it_is_initializable()
    {
        $this->shouldHaveType(SendPendingReloads::class);
    }

    function it_sends_one_reload_per_distinct_job()
    {
        $this->queue->claimPendingJobs()->willReturn([
            self::TRUNKS_ADDRESS_RELOAD,
            self::TRUNKS_ADDRESS_RELOAD,
            self::USERS_DOMAIN_RELOAD,
            self::TRUNKS_ADDRESS_RELOAD,
        ]);

        $this->sender
            ->send('ProxyTrunk', 8001, 'permissions.addressReload')
            ->shouldBeCalledOnce();
        $this->sender
            ->send('ProxyUser', 8000, 'domain.reload')
            ->shouldBeCalledOnce();

        $this->execute();
    }

    function it_requeues_the_reloads_that_fail()
    {
        $this->queue->claimPendingJobs()->willReturn([
            self::TRUNKS_ADDRESS_RELOAD,
            self::USERS_DOMAIN_RELOAD,
        ]);
        $this->sender
            ->send('ProxyTrunk', 8001, 'permissions.addressReload')
            ->willReturn(false);

        $this->queue
            ->requeue(['rpcEntity' => 'ProxyTrunk', 'rpcPort' => 8001, 'rpcMethod' => 'permissions.addressReload'])
            ->shouldBeCalledOnce();
        $this->queue
            ->requeue(['rpcEntity' => 'ProxyUser', 'rpcPort' => 8000, 'rpcMethod' => 'domain.reload'])
            ->shouldNotBeCalled();

        $this->execute();
    }

    function it_releases_the_batch_after_sending()
    {
        $this->queue->claimPendingJobs()->willReturn([
            self::TRUNKS_ADDRESS_RELOAD,
        ]);

        $this->queue->release()->shouldBeCalledOnce();

        $this->execute();
    }

    function it_drops_and_logs_payloads_that_are_not_reload_jobs()
    {
        $this->queue->claimPendingJobs()->willReturn([
            'garbage',
        ]);

        $this->sender->send(Argument::cetera())->shouldNotBeCalled();
        $this->queue->requeue(Argument::any())->shouldNotBeCalled();
        $this->logger->error(Argument::containingString('garbage'))->shouldBeCalledOnce();

        $this->execute();
    }
}
