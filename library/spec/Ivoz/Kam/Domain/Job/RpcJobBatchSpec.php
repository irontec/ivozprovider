<?php

namespace spec\Ivoz\Kam\Domain\Job;

use Ivoz\Kam\Domain\Job\RpcJobBatch;
use PhpSpec\ObjectBehavior;

class RpcJobBatchSpec extends ObjectBehavior
{
    private const TRUNKS_ADDRESS_RELOAD = '{"rpcEntity":"ProxyTrunk","rpcPort":8000,"rpcMethod":"permissions.addressReload"}';
    private const USERS_ADDRESS_RELOAD = '{"rpcEntity":"ProxyUser","rpcPort":8000,"rpcMethod":"permissions.addressReload"}';
    private const TRUNKS_LCR_RELOAD = '{"rpcEntity":"ProxyTrunk","rpcPort":8000,"rpcMethod":"lcr.reload"}';

    function let()
    {
        $this->beConstructedThrough('fromPayloads', [[]]);
    }

    function it_is_initializable()
    {
        $this->shouldHaveType(RpcJobBatch::class);
    }

    function it_is_empty_without_payloads()
    {
        $this->getJobs()->shouldReturn([]);
        $this->getDiscardedPayloads()->shouldReturn([]);
    }

    function it_keeps_one_job_per_distinct_reload()
    {
        $this->beConstructedThrough('fromPayloads', [[
            self::TRUNKS_ADDRESS_RELOAD,
            self::TRUNKS_ADDRESS_RELOAD,
            self::TRUNKS_ADDRESS_RELOAD,
        ]]);

        $this->getJobs()->shouldReturn([
            ['rpcEntity' => 'ProxyTrunk', 'rpcPort' => 8000, 'rpcMethod' => 'permissions.addressReload'],
        ]);
    }

    function it_keeps_distinct_jobs_in_first_appearance_order()
    {
        $this->beConstructedThrough('fromPayloads', [[
            self::TRUNKS_LCR_RELOAD,
            self::TRUNKS_ADDRESS_RELOAD,
            self::TRUNKS_LCR_RELOAD,
            self::USERS_ADDRESS_RELOAD,
            self::TRUNKS_ADDRESS_RELOAD,
        ]]);

        $this->getJobs()->shouldReturn([
            ['rpcEntity' => 'ProxyTrunk', 'rpcPort' => 8000, 'rpcMethod' => 'lcr.reload'],
            ['rpcEntity' => 'ProxyTrunk', 'rpcPort' => 8000, 'rpcMethod' => 'permissions.addressReload'],
            ['rpcEntity' => 'ProxyUser', 'rpcPort' => 8000, 'rpcMethod' => 'permissions.addressReload'],
        ]);
    }

    function it_tells_apart_the_same_method_on_different_ports()
    {
        $this->beConstructedThrough('fromPayloads', [[
            self::TRUNKS_LCR_RELOAD,
            '{"rpcEntity":"ProxyTrunk","rpcPort":8001,"rpcMethod":"lcr.reload"}',
        ]]);

        $this->getJobs()->shouldHaveCount(2);
    }

    function it_discards_payloads_that_are_not_reload_jobs()
    {
        $this->beConstructedThrough('fromPayloads', [[
            'not json',
            '{"rpcEntity":"ProxyTrunk"}',
            '{"rpcEntity":"ProxyTrunk","rpcPort":"8000","rpcMethod":"lcr.reload"}',
            self::TRUNKS_LCR_RELOAD,
        ]]);

        $this->getJobs()->shouldReturn([
            ['rpcEntity' => 'ProxyTrunk', 'rpcPort' => 8000, 'rpcMethod' => 'lcr.reload'],
        ]);
        $this->getDiscardedPayloads()->shouldReturn([
            'not json',
            '{"rpcEntity":"ProxyTrunk"}',
            '{"rpcEntity":"ProxyTrunk","rpcPort":"8000","rpcMethod":"lcr.reload"}',
        ]);
    }
}
