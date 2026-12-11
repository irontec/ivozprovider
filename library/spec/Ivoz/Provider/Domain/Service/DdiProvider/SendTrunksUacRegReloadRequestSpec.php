<?php

namespace spec\Ivoz\Provider\Domain\Service\DdiProvider;

use Ivoz\Core\Domain\Service\LifecycleEventHandlerInterface;
use Ivoz\Kam\Domain\Service\TrunksClientInterface;
use Ivoz\Provider\Domain\Model\DdiProvider\DdiProviderInterface;
use Ivoz\Provider\Domain\Service\DdiProvider\DdiProviderLifecycleEventHandlerInterface;
use Ivoz\Provider\Domain\Service\DdiProvider\SendTrunksUacRegReloadRequest;
use PhpSpec\Exception\Example\FailureException;
use PhpSpec\ObjectBehavior;
use spec\HelperTrait;

class SendTrunksUacRegReloadRequestSpec extends ObjectBehavior
{
    use HelperTrait;

    protected $trunksClient;

    public function let()
    {
        $this->trunksClient = $this->getTestDouble(TrunksClientInterface::class);

        $this->beConstructedWith(
            $this->trunksClient
        );
    }

    function it_is_initializable()
    {
        $this->shouldHaveType(SendTrunksUacRegReloadRequest::class);
    }

    function it_should_be_on_commit_lifecycle_service()
    {
        $this->shouldBeAnInstanceOf(
            DdiProviderLifecycleEventHandlerInterface::class
        );

        $binding = SendTrunksUacRegReloadRequest::getSubscribedEvents();

        if ($binding != [LifecycleEventHandlerInterface::EVENT_ON_COMMIT => 200]) {
            throw new FailureException('On commit binding expected');
        }
    }

    function it_reloads_trunks_uac_reg_when_removed()
    {
        $this
            ->trunksClient
            ->reloadUacReg()
            ->shouldBeCalledOnce();

        $this->execute(
            $this->getDdiProvider(true)
        );
    }

    function it_does_nothing_when_not_removed()
    {
        $this
            ->trunksClient
            ->reloadUacReg()
            ->shouldNotBeCalled();

        $this->execute(
            $this->getDdiProvider(false)
        );
    }

    private function getDdiProvider(bool $hasBeenDeleted)
    {
        $ddiProvider = $this->getTestDouble(DdiProviderInterface::class);
        $this->getterProphecy(
            $ddiProvider,
            ['hasBeenDeleted' => $hasBeenDeleted],
            true
        );

        return $ddiProvider->reveal();
    }
}
