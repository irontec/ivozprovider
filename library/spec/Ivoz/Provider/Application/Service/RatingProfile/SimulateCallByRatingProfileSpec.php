<?php

namespace spec\Ivoz\Provider\Application\Service\RatingProfile;

use Ivoz\Cgr\Domain\Model\TpRatingProfile\SimulatedCall;
use Ivoz\Cgr\Infrastructure\Cgrates\Service\BillingService;
use Ivoz\Provider\Application\Service\RatingProfile\SimulateCallByRatingProfile;
use Ivoz\Provider\Domain\Model\Brand\BrandInterface;
use Ivoz\Provider\Domain\Model\Carrier\CarrierInterface;
use Ivoz\Provider\Domain\Model\Company\CompanyInterface;
use Ivoz\Provider\Domain\Model\CompanyRelRoutingTag\CompanyRelRoutingTagInterface;
use Ivoz\Provider\Domain\Model\Currency\CurrencyInterface;
use Ivoz\Provider\Domain\Model\RatingPlanGroup\RatingPlanGroupDto;
use Ivoz\Provider\Domain\Model\RatingPlanGroup\RatingPlanGroupInterface;
use Ivoz\Provider\Domain\Model\RatingPlanGroup\TarificationInfo;
use Ivoz\Provider\Domain\Model\RatingProfile\RatingProfileInterface;
use Ivoz\Provider\Domain\Model\RatingProfile\RatingProfileRepository;
use Ivoz\Provider\Domain\Model\RoutingTag\RoutingTagInterface;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use spec\HelperTrait;

class SimulateCallByRatingProfileSpec extends ObjectBehavior
{
    use HelperTrait;

    protected $billingService;
    protected $ratingProfileRepository;
    protected $brand;
    protected $ratingProfile;

    public function let(
        BillingService $billingService,
        RatingProfileRepository $ratingProfileRepository
    ) {
        $this->billingService = $billingService;
        $this->ratingProfileRepository = $ratingProfileRepository;

        $this->beConstructedWith(
            $this->billingService,
            $this->ratingProfileRepository
        );

        $this->brand = $this->getTestDouble(BrandInterface::class);
        $this->getterProphecy(
            $this->brand,
            ['getCgrTenant' => 'b1'],
            false
        );

        $currency = $this->getTestDouble(CurrencyInterface::class);
        $this->getterProphecy(
            $currency,
            ['getSymbol' => '€'],
            false
        );

        $ratingPlanGroup = $this->getTestDouble(RatingPlanGroupInterface::class);
        $this->getterProphecy(
            $ratingPlanGroup,
            ['getCurrency' => $currency],
            false
        );

        $this->ratingProfile = $this->getTestDouble(RatingProfileInterface::class);
        $this->getterProphecy(
            $this->ratingProfile,
            ['getRatingPlanGroup' => $ratingPlanGroup],
            false
        );

        $this
            ->ratingProfileRepository
            ->find(1)
            ->willReturn($this->ratingProfile);
    }

    function it_is_initializable()
    {
        $this->shouldHaveType(SimulateCallByRatingProfile::class);
    }

    function it_simulates_with_company_subject()
    {
        $this->prepareOwner('getCompany', CompanyInterface::class, 'c1');
        $this->expectSimulationWithSubject('c1');

        $this
            ->execute($this->brand, 60, '+34944048182', 1, null)
            ->shouldBeAnInstanceOf(TarificationInfo::class);
    }

    function it_simulates_with_carrier_subject()
    {
        $this->getterProphecy(
            $this->ratingProfile,
            ['getCompany' => null],
            false
        );
        $this->prepareOwner('getCarrier', CarrierInterface::class, 'cr2');
        $this->expectSimulationWithSubject('cr2');

        $this
            ->execute($this->brand, 60, '+34944048182', 1, null)
            ->shouldBeAnInstanceOf(TarificationInfo::class);
    }

    function it_simulates_routing_tag_profiles_without_routing_tag()
    {
        $routingTag = $this->getTestDouble(RoutingTagInterface::class);
        $this->getterProphecy(
            $this->ratingProfile,
            ['getRoutingTag' => $routingTag],
            false
        );
        $this->prepareOwner('getCompany', CompanyInterface::class, 'c1');
        $this->expectSimulationWithSubject('c1');

        $this
            ->execute($this->brand, 60, '+34944048182', 1, null)
            ->shouldBeAnInstanceOf(TarificationInfo::class);
    }

    function it_simulates_with_client_routing_tag_subject()
    {
        $company = $this->prepareOwner('getCompany', CompanyInterface::class, 'c1');
        $this->prepareRoutingTags($company);
        $this->expectSimulationWithSubject('c1rt3');

        $this
            ->execute($this->brand, 60, '+34944048182', 1, 3)
            ->shouldBeAnInstanceOf(TarificationInfo::class);
    }

    function it_throws_exception_with_foreign_routing_tag()
    {
        $company = $this->prepareOwner('getCompany', CompanyInterface::class, 'c1');
        $this->prepareRoutingTags($company);

        $this
            ->billingService
            ->simulateCallByRatingProfile(Argument::cetera())
            ->shouldNotBeCalled();

        $this
            ->shouldThrow(
                new \DomainException('Routing Tag not found', 404)
            )
            ->during('execute', [$this->brand, 60, '+34944048182', 1, 9]);
    }

    function it_throws_exception_with_carrier_routing_tag()
    {
        $this->getterProphecy(
            $this->ratingProfile,
            ['getCompany' => null],
            false
        );
        $this->prepareOwner('getCarrier', CarrierInterface::class, 'cr2');

        $this
            ->billingService
            ->simulateCallByRatingProfile(Argument::cetera())
            ->shouldNotBeCalled();

        $this
            ->shouldThrow(
                new \DomainException('Routing Tag not found', 404)
            )
            ->during('execute', [$this->brand, 60, '+34944048182', 1, 3]);
    }

    function it_throws_exception_without_owner()
    {
        $this->getterProphecy(
            $this->ratingProfile,
            [
                'getCompany' => null,
                'getCarrier' => null,
            ],
            false
        );

        $this
            ->billingService
            ->simulateCallByRatingProfile(Argument::cetera())
            ->shouldNotBeCalled();

        $this
            ->shouldThrow(
                new \DomainException('Rating Profile owner not found', 404)
            )
            ->during('execute', [$this->brand, 60, '+34944048182', 1, null]);
    }

    private function prepareOwner(string $getter, string $fqdn, string $subject)
    {
        $owner = $this->getTestDouble($fqdn);
        $this->getterProphecy(
            $owner,
            ['getCgrSubject' => $subject],
            true
        );

        $this->getterProphecy(
            $this->ratingProfile,
            [$getter => $owner],
            true
        );

        return $owner;
    }

    private function prepareRoutingTags($company)
    {
        $routingTag = $this->getTestDouble(RoutingTagInterface::class);
        $this->getterProphecy(
            $routingTag,
            [
                'getId' => 3,
                'getCgrSubject' => 'rt3',
            ],
            false
        );

        $relRoutingTag = $this->getTestDouble(CompanyRelRoutingTagInterface::class);
        $this->getterProphecy(
            $relRoutingTag,
            ['getRoutingTag' => $routingTag],
            true
        );

        $this->getterProphecy(
            $company,
            [
                'getRelRoutingTags' => function () use ($relRoutingTag) {
                    return [[Argument::any()], [$relRoutingTag]];
                },
            ],
            true
        );
    }

    private function expectSimulationWithSubject(string $subject)
    {
        $ratingPlanGroupDto = new RatingPlanGroupDto();
        $ratingPlanGroupDto->setNameEn('Active plan');

        $simulatedCall = $this->getTestDouble(SimulatedCall::class);
        $this->getterProphecy(
            $simulatedCall,
            [
                'getErrorMessage' => null,
                'getRatingPlanGroup' => $ratingPlanGroupDto,
                'getCallDate' => new \DateTime('2026-12-17 10:00:00'),
                'getCallDuration' => 60,
                'getPatternName' => 'Spain',
                'getPrefix' => '+34',
                'getConnectionFee' => 0.0,
                'getIntervalStart' => '0',
                'getRate' => 0.01,
                'getChargePeriod' => 1,
                'getCost' => 0.6,
            ],
            false
        );

        $this
            ->billingService
            ->simulateCallByRatingProfile(
                'b1',
                $subject,
                '+34944048182',
                60
            )
            ->willReturn($simulatedCall)
            ->shouldBeCalled();
    }
}
