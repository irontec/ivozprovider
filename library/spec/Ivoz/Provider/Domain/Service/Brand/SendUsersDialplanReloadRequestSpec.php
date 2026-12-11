<?php

namespace spec\Ivoz\Provider\Domain\Service\Brand;

use Ivoz\Core\Domain\Service\LifecycleEventHandlerInterface;
use Ivoz\Kam\Domain\Service\UsersClientInterface;
use Ivoz\Provider\Domain\Model\Brand\BrandInterface;
use Ivoz\Provider\Domain\Service\Brand\BrandLifecycleEventHandlerInterface;
use Ivoz\Provider\Domain\Service\Brand\SendUsersDialplanReloadRequest;
use PhpSpec\Exception\Example\FailureException;
use PhpSpec\ObjectBehavior;
use spec\HelperTrait;

class SendUsersDialplanReloadRequestSpec extends ObjectBehavior
{
    use HelperTrait;

    protected $usersClient;

    public function let()
    {
        $this->usersClient = $this->getTestDouble(UsersClientInterface::class);

        $this->beConstructedWith(
            $this->usersClient
        );
    }

    function it_is_initializable()
    {
        $this->shouldHaveType(SendUsersDialplanReloadRequest::class);
    }

    function it_should_be_on_commit_lifecycle_service()
    {
        $this->shouldBeAnInstanceOf(
            BrandLifecycleEventHandlerInterface::class
        );

        $binding = SendUsersDialplanReloadRequest::getSubscribedEvents();

        if ($binding != [LifecycleEventHandlerInterface::EVENT_ON_COMMIT => 100]) {
            throw new FailureException('On commit binding expected');
        }
    }

    function it_reloads_users_dialplan_when_brand_is_removed()
    {
        $this
            ->usersClient
            ->reloadDialplan()
            ->shouldBeCalledOnce();

        $this->execute(
            $this->getBrand(true)
        );
    }

    function it_does_nothing_when_brand_is_not_removed()
    {
        $this
            ->usersClient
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
