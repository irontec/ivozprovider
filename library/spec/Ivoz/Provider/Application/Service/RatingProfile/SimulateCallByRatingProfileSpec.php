<?php

namespace spec\Ivoz\Provider\Application\Service\RatingProfile;

use Ivoz\Cgr\Domain\Model\TpRatingProfile\SimulatedCall;
use Ivoz\Cgr\Domain\Model\TpRatingProfile\TpRatingProfileInterface;
use Ivoz\Cgr\Infrastructure\Cgrates\Service\BillingService;
use Ivoz\Provider\Application\Service\RatingProfile\SimulateCallByRatingProfile;
use Ivoz\Provider\Domain\Model\Brand\BrandInterface;
use Ivoz\Provider\Domain\Model\Currency\CurrencyInterface;
use Ivoz\Provider\Domain\Model\RatingPlanGroup\RatingPlanGroupDto;
use Ivoz\Provider\Domain\Model\RatingPlanGroup\RatingPlanGroupInterface;
use Ivoz\Provider\Domain\Model\RatingPlanGroup\TarificationInfo;
use Ivoz\Provider\Domain\Model\RatingProfile\RatingProfileInterface;
use Ivoz\Provider\Domain\Model\RatingProfile\RatingProfileRepository;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;

class SimulateCallByRatingProfileSpec extends ObjectBehavior
{
    protected $billingService;
    protected $ratingProfileRepository;
    protected $brand;
    protected $ratingProfile;
    protected $tpRatingProfile;
    protected $simulatedCall;

    public function let(
        BillingService $billingService,
        RatingProfileRepository $ratingProfileRepository,
        BrandInterface $brand,
        RatingProfileInterface $ratingProfile,
        RatingPlanGroupInterface $ratingPlanGroup,
        CurrencyInterface $currency,
        TpRatingProfileInterface $tpRatingProfile,
        SimulatedCall $simulatedCall
    ) {
        $this->billingService = $billingService;
        $this->ratingProfileRepository = $ratingProfileRepository;
        $this->brand = $brand;
        $this->ratingProfile = $ratingProfile;
        $this->tpRatingProfile = $tpRatingProfile;
        $this->simulatedCall = $simulatedCall;

        $brand->getCgrTenant()->willReturn('b1');

        $currency->getSymbol()->willReturn('€');
        $ratingPlanGroup->getCurrency()->willReturn($currency);

        $ratingProfile->getRatingPlanGroup()->willReturn($ratingPlanGroup);
        $ratingProfile->getTpRatingProfiles()->willReturn([$tpRatingProfile]);
        $ratingProfileRepository->find(5)->willReturn($ratingProfile);

        $tpRatingProfile->getSubject()->willReturn('c1rt2');

        $ratingPlanGroupDto = new RatingPlanGroupDto();
        $ratingPlanGroupDto->setNameEn('Plan with routing tag');

        $simulatedCall->getErrorMessage()->willReturn(null);
        $simulatedCall->getRatingPlanGroup()->willReturn($ratingPlanGroupDto);
        $simulatedCall->getCallDate()->willReturn(new \DateTime('2026-12-14 10:00:00'));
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

    function it_simulates_with_the_rating_profile_subject()
    {
        $this
            ->billingService
            ->simulateCallByRatingProfile('b1', 'c1rt2', '+34987654321', 60)
            ->shouldBeCalled()
            ->willReturn($this->simulatedCall);

        $this
            ->execute($this->brand, 60, '+34987654321', 5)
            ->shouldBeAnInstanceOf(TarificationInfo::class);
    }

    function it_simulates_carrier_rating_profiles()
    {
        $this->ratingProfile->getCompany()->willReturn(null);
        $this->tpRatingProfile->getSubject()->willReturn('cr3');

        $this
            ->billingService
            ->simulateCallByRatingProfile('b1', 'cr3', '+34987654321', 60)
            ->shouldBeCalled()
            ->willReturn($this->simulatedCall);

        $this
            ->execute($this->brand, 60, '+34987654321', 5)
            ->shouldBeAnInstanceOf(TarificationInfo::class);
    }

    function it_throws_exception_when_rating_profile_is_not_synced()
    {
        $this->ratingProfile->getTpRatingProfiles()->willReturn([]);

        $this
            ->billingService
            ->simulateCallByRatingProfile(Argument::cetera())
            ->shouldNotBeCalled();

        $this
            ->shouldThrow(new \DomainException('Rating Profile has no billing subject', 404))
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
