<?php

namespace spec\Ivoz\Provider\Domain\Service\Company;

use Ivoz\Core\Domain\Service\LifecycleEventHandlerInterface;
use Ivoz\Kam\Domain\Service\TrunksClientInterface;
use Ivoz\Provider\Domain\Model\Company\CompanyInterface;
use Ivoz\Provider\Domain\Service\Company\CompanyLifecycleEventHandlerInterface;
use Ivoz\Provider\Domain\Service\Company\SendTrunksLcrReloadRequest;
use PhpSpec\Exception\Example\FailureException;
use PhpSpec\ObjectBehavior;
use spec\HelperTrait;

class SendTrunksLcrReloadRequestSpec extends ObjectBehavior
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
        $this->shouldHaveType(SendTrunksLcrReloadRequest::class);
    }

    function it_should_be_on_commit_lifecycle_service()
    {
        $this->shouldBeAnInstanceOf(
            CompanyLifecycleEventHandlerInterface::class
        );

        $binding = SendTrunksLcrReloadRequest::getSubscribedEvents();

        if ($binding != [LifecycleEventHandlerInterface::EVENT_ON_COMMIT => 200]) {
            throw new FailureException('On commit binding expected');
        }
    }

    function it_reloads_trunks_lcr_when_company_is_removed()
    {
        $this
            ->trunksClient
            ->reloadLcr()
            ->shouldBeCalledOnce();

        $this->execute(
            $this->getCompany(true)
        );
    }

    function it_does_nothing_when_company_is_not_removed()
    {
        $this
            ->trunksClient
            ->reloadLcr()
            ->shouldNotBeCalled();

        $this->execute(
            $this->getCompany(false)
        );
    }

    private function getCompany(bool $hasBeenDeleted)
    {
        $company = $this->getTestDouble(CompanyInterface::class);
        $this->getterProphecy(
            $company,
            ['hasBeenDeleted' => $hasBeenDeleted],
            true
        );

        return $company->reveal();
    }
}
