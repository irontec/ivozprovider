<?php

namespace spec\Ivoz\Provider\Application\Service\RatingProfile;

use Ivoz\Cgr\Domain\Model\TpRatingProfile\SimulatedCall;
use Ivoz\Cgr\Infrastructure\Cgrates\Service\BillingService;
use Ivoz\Provider\Application\Service\RatingProfile\SimulateCallByRatingProfile;
use Ivoz\Provider\Domain\Model\Brand\BrandInterface;
use Ivoz\Provider\Domain\Model\Carrier\CarrierInterface;
use Ivoz\Provider\Domain\Model\Company\CompanyInterface;
use Ivoz\Provider\Domain\Model\Currency\CurrencyInterface;
use Ivoz\Provider\Domain\Model\RatingPlanGroup\RatingPlanGroupDto;
use Ivoz\Provider\Domain\Model\RatingPlanGroup\RatingPlanGroupInterface;
use Ivoz\Provider\Domain\Model\RatingPlanGroup\TarificationInfo;
use Ivoz\Provider\Domain\Model\RatingProfile\RatingProfileInterface;
use Ivoz\Provider\Domain\Model\RatingProfile\RatingProfileRepository;
use Ivoz\Provider\Domain\Model\RoutingTag\RoutingTagInterface;
use Doctrine\Common\Collections\Criteria;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;

class SimulateCallByRatingProfileSpec extends ObjectBehavior
{
    protected $billingService;
    protected $ratingProfileRepository;
    protected $brand;
    protected $ratingProfile;
    protected $simulatedCall;
    protected $company;

    public function let(
        BillingService $billingService,
        RatingProfileRepository $ratingProfileRepository,
        BrandInterface $brand,
        RatingProfileInterface $ratingProfile,
        RatingPlanGroupInterface $ratingPlanGroup,
        CurrencyInterface $currency,
        CompanyInterface $company,
        SimulatedCall $simulatedCall
    ) {
        $this->billingService = $billingService;
        $this->ratingProfileRepository = $ratingProfileRepository;
        $this->brand = $brand;
        $this->ratingProfile = $ratingProfile;
        $this->simulatedCall = $simulatedCall;
        $this->company = $company;

        $brand->getCgrTenant()->willReturn('b1');

        $currency->getSymbol()->willReturn('€');
        $ratingPlanGroup->getCurrency()->willReturn($currency);

        $company->getCgrSubject()->willReturn('c1');
        $company
            ->getRatingProfiles(Argument::type(Criteria::class))
            ->willReturn([$ratingProfile]);

        $ratingProfile->getRatingPlanGroup()->willReturn($ratingPlanGroup);
        $ratingProfile->getCompany()->willReturn($company);
        $ratingProfile->getCarrier()->willReturn(null);
        $ratingProfileRepository->find(5)->willReturn($ratingProfile);

        $ratingPlanGroupDto = new RatingPlanGroupDto();
        $ratingPlanGroupDto->setNameEn('Active plan');

        $simulatedCall->getErrorMessage()->willReturn(null);
        $simulatedCall->getRatingPlanGroup()->willReturn($ratingPlanGroupDto);
        $simulatedCall->getCallDate()->willReturn(new \DateTime('2026-12-16 10:00:00'));
        $simulatedCall->getCallDuration()->willReturn(60);
        $simulatedCall->getPatternName()->willReturn('Spain');
        $simulatedCall->getPrefix()->willReturn('+34');
        $simulatedCall->getConnectionFee()->willReturn(0.0);
        $simulatedCall->getIntervalStart()->willReturn('0s');
        $simulatedCall->getRate()->willReturn(0.02);
        $simulatedCall->getChargePeriod()->willReturn(60);
        $simulatedCall->getCost()->willReturn(0.02);

        $this->beConstructedWith(
            $billingService,
            $ratingProfileRepository
        );
    }

    function it_is_initializable()
    {
        $this->shouldHaveType(SimulateCallByRatingProfile::class);
    }

    function it_simulates_with_the_company_subject()
    {
        $this
            ->billingService
            ->simulateCallByRatingProfile('b1', 'c1', '+34987654321', 60)
            ->shouldBeCalled()
            ->willReturn($this->simulatedCall);

        $this
            ->execute($this->brand, 60, '+34987654321', 5)
            ->shouldBeAnInstanceOf(TarificationInfo::class);
    }

    function it_ignores_the_rating_profile_routing_tag(
        RoutingTagInterface $routingTag
    ) {
        $routingTag->getCgrSubject()->willReturn('rt2');
        $this->ratingProfile->getRoutingTag()->willReturn($routingTag);

        $this
            ->billingService
            ->simulateCallByRatingProfile('b1', 'c1', '+34987654321', 60)
            ->shouldBeCalled()
            ->willReturn($this->simulatedCall);

        $this
            ->execute($this->brand, 60, '+34987654321', 5)
            ->shouldBeAnInstanceOf(TarificationInfo::class);
    }

    function it_simulates_with_the_carrier_subject(
        CarrierInterface $carrier
    ) {
        $carrier->getCgrSubject()->willReturn('cr3');
        $carrier
            ->getRatingProfiles(Argument::type(Criteria::class))
            ->willReturn([$this->ratingProfile]);
        $this->ratingProfile->getCompany()->willReturn(null);
        $this->ratingProfile->getCarrier()->willReturn($carrier);

        $this
            ->billingService
            ->simulateCallByRatingProfile('b1', 'cr3', '+34987654321', 60)
            ->shouldBeCalled()
            ->willReturn($this->simulatedCall);

        $this
            ->execute($this->brand, 60, '+34987654321', 5)
            ->shouldBeAnInstanceOf(TarificationInfo::class);
    }

    function it_throws_exception_when_destination_is_not_allowed()
    {
        $this
            ->billingService
            ->simulateCallByRatingProfile('b1', 'c1', '+34987654321', 60)
            ->willThrow(new \RuntimeException('SERVER_ERROR: UNAUTHORIZED_DESTINATION'));

        $this
            ->shouldThrow(new \DomainException('Active pricing plan does not allow to call introduced phone number'))
            ->during('execute', [$this->brand, 60, '+34987654321', 5]);
    }

    function it_throws_exception_when_there_is_no_active_rating_plan()
    {
        $this
            ->billingService
            ->simulateCallByRatingProfile('b1', 'c1', '+34987654321', 60)
            ->willThrow(new \RuntimeException('SERVER_ERROR: RATING_PLAN_NOT_FOUND'));

        $this
            ->shouldThrow(new \DomainException('No active pricing plan'))
            ->during('execute', [$this->brand, 60, '+34987654321', 5]);
    }

    function it_throws_exception_when_there_is_no_active_rating_profile_without_routing_tag()
    {
        $this
            ->company
            ->getRatingProfiles(Argument::type(Criteria::class))
            ->willReturn([]);

        $this
            ->billingService
            ->simulateCallByRatingProfile(Argument::cetera())
            ->shouldNotBeCalled();

        $this
            ->shouldThrow(new \DomainException('No active pricing plan'))
            ->during('execute', [$this->brand, 60, '+34987654321', 5]);
    }

    function it_throws_exception_when_rating_profile_is_not_found()
    {
        $this->ratingProfileRepository->find(5)->willReturn(null);

        $this
            ->shouldThrow(new \DomainException('Rating Profile not found', 404))
            ->during('execute', [$this->brand, 60, '+34987654321', 5]);
    }

    function it_throws_exception_on_non_e164_numbers()
    {
        $this
            ->shouldThrow(\DomainException::class)
            ->during('execute', [$this->brand, 60, '987654321', 5]);
    }
}
