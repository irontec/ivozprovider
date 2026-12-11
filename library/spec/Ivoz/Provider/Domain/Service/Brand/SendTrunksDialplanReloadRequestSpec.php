<?php

namespace spec\Ivoz\Provider\Domain\Service\Brand;

use Ivoz\Core\Domain\Service\LifecycleEventHandlerInterface;
use Ivoz\Kam\Domain\Service\TrunksClientInterface;
use Ivoz\Provider\Domain\Model\Brand\BrandInterface;
use Ivoz\Provider\Domain\Service\Brand\BrandLifecycleEventHandlerInterface;
use Ivoz\Provider\Domain\Service\Brand\SendTrunksDialplanReloadRequest;
use PhpSpec\Exception\Example\FailureException;
use PhpSpec\ObjectBehavior;
use spec\HelperTrait;

class SendTrunksDialplanReloadRequestSpec extends ObjectBehavior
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
        $this->shouldHaveType(SendTrunksDialplanReloadRequest::class);
    }

    function it_should_be_on_commit_lifecycle_service()
    {
        $this->shouldBeAnInstanceOf(
            BrandLifecycleEventHandlerInterface::class
        );

        $binding = SendTrunksDialplanReloadRequest::getSubscribedEvents();

        if ($binding != [LifecycleEventHandlerInterface::EVENT_ON_COMMIT => 300]) {
            throw new FailureException('On commit binding expected');
        }
    }

    function it_reloads_trunks_dialplan_when_brand_is_removed()
    {
        $this
            ->trunksClient
            ->reloadDialplan()
            ->shouldBeCalledOnce();

        $this->execute(
            $this->getBrand(true)
        );
    }

    function it_does_nothing_when_brand_is_not_removed()
    {
        $this
            ->trunksClient
            ->reloadDialplan()
            ->shouldNotBeCalled();

        $this->execute(
            $this->getBrand(false)
        );
    }

    private function getBrand(bool $hasBeenDeleted)
    {
        $brand = $this->getTestDouble(BrandInterface::class);
        $this->getterProphecy(
            $brand,
            ['hasBeenDeleted' => $hasBeenDeleted],
            true
        );

        return $brand->reveal();
    }
}
