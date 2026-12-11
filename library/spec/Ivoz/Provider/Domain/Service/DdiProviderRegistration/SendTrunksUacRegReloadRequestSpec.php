<?php

namespace spec\Ivoz\Provider\Domain\Service\DdiProviderRegistration;

use Ivoz\Core\Domain\Service\LifecycleEventHandlerInterface;
use Ivoz\Kam\Domain\Service\TrunksClientInterface;
use Ivoz\Provider\Domain\Model\DdiProviderRegistration\DdiProviderRegistrationInterface;
use Ivoz\Provider\Domain\Service\DdiProviderRegistration\DdiProviderRegistrationLifecycleEventHandlerInterface;
use Ivoz\Provider\Domain\Service\DdiProviderRegistration\SendTrunksUacRegReloadRequest;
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
            DdiProviderRegistrationLifecycleEventHandlerInterface::class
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
            $this->getDdiProviderRegistration(true)
        );
    }

    function it_does_nothing_when_not_removed()
    {
        $this
            ->trunksClient
            ->reloadUacReg()
            ->shouldNotBeCalled();

        $this->execute(
            $this->getDdiProviderRegistration(false)
        );
    }

    private function getDdiProviderRegistration(bool $hasBeenDeleted)
    {
        $ddiProviderRegistration = $this->getTestDouble(DdiProviderRegistrationInterface::class);
        $this->getterProphecy(
            $ddiProviderRegistration,
            ['hasBeenDeleted' => $hasBeenDeleted],
            true
        );

        return $ddiProviderRegistration->reveal();
    }
}
