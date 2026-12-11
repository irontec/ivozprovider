<?php

namespace spec\Ivoz\Provider\Domain\Service\DdiProviderAddress;

use Ivoz\Core\Domain\Service\LifecycleEventHandlerInterface;
use Ivoz\Kam\Domain\Service\TrunksClientInterface;
use Ivoz\Provider\Domain\Model\DdiProviderAddress\DdiProviderAddressInterface;
use Ivoz\Provider\Domain\Service\DdiProviderAddress\DdiProviderAddressLifecycleEventHandlerInterface;
use Ivoz\Provider\Domain\Service\DdiProviderAddress\SendTrunksAddressPermissionsReloadRequest;
use PhpSpec\Exception\Example\FailureException;
use PhpSpec\ObjectBehavior;
use spec\HelperTrait;

class SendTrunksAddressPermissionsReloadRequestSpec extends ObjectBehavior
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
        $this->shouldHaveType(SendTrunksAddressPermissionsReloadRequest::class);
    }

    function it_should_be_on_commit_lifecycle_service()
    {
        $this->shouldBeAnInstanceOf(
            DdiProviderAddressLifecycleEventHandlerInterface::class
        );

        $binding = SendTrunksAddressPermissionsReloadRequest::getSubscribedEvents();

        if ($binding != [LifecycleEventHandlerInterface::EVENT_ON_COMMIT => 200]) {
            throw new FailureException('On commit binding expected');
        }
    }

    function it_reloads_trunks_address_permissions_when_address_is_removed()
    {
        $this
            ->trunksClient
            ->reloadAddressPermissions()
            ->shouldBeCalledOnce();

        $this->execute(
            $this->getDdiProviderAddress(true)
        );
    }

    function it_does_nothing_when_address_is_not_removed()
    {
        $this
            ->trunksClient
            ->reloadAddressPermissions()
            ->shouldNotBeCalled();

        $this->execute(
            $this->getDdiProviderAddress(false)
        );
    }

    private function getDdiProviderAddress(bool $hasBeenDeleted)
    {
        $ddiProviderAddress = $this->getTestDouble(DdiProviderAddressInterface::class);
        $this->getterProphecy(
            $ddiProviderAddress,
            ['hasBeenDeleted' => $hasBeenDeleted],
            true
        );

        return $ddiProviderAddress->reveal();
    }
}
