<?php

namespace Ivoz\Provider\Application\Service\RatingProfile;

use Doctrine\Common\Collections\Criteria;
use Ivoz\Cgr\Domain\Model\TpRatingProfile\SimulatedCall;
use Ivoz\Cgr\Infrastructure\Cgrates\Service\BillingService;
use Ivoz\Provider\Domain\Model\Brand\BrandInterface;
use Ivoz\Provider\Domain\Model\Carrier\CarrierInterface;
use Ivoz\Provider\Domain\Model\Company\CompanyInterface;
use Ivoz\Provider\Domain\Model\Currency\CurrencyDto;
use Ivoz\Provider\Domain\Model\Currency\CurrencyInterface;
use Ivoz\Provider\Domain\Model\RatingPlanGroup\TarificationInfo;
use Ivoz\Provider\Domain\Model\RatingProfile\RatingProfileInterface;
use Ivoz\Provider\Domain\Model\RatingProfile\RatingProfileRepository;

class SimulateCallByRatingProfile
{
    public const UNAUTHORIZED_DESTINATION_MSG = 'Active pricing plan does not allow to call introduced phone number';
    public const NO_ACTIVE_RATING_PLAN_MSG = 'No active pricing plan';

    public function __construct(
        private BillingService $billingService,
        private RatingProfileRepository $ratingProfileRepository
    ) {
    }

    public function execute(
        BrandInterface $brand,
        int $duration,
        string $phoneNumber,
        int $ratingProfileId
    ): TarificationInfo {
        if ($duration < 1) {
            $duration = 60;
        }

        if ($phoneNumber[0] !== '+') {
            throw new \DomainException('Phone number must be in E.164 format (prefixed by "+" symbol)');
        }


        /** @var ?RatingProfileInterface $ratingProfile */
        $ratingProfile = $this
            ->ratingProfileRepository
            ->find($ratingProfileId);

        if (is_null($ratingProfile)) {
            throw new \DomainException('Rating Profile not found', 404);
        }

        $owner = $ratingProfile->getCompany() ?? $ratingProfile->getCarrier();
        if (is_null($owner)) {
            throw new \DomainException('Company not found', 404);
        }

        if (!$this->hasActiveRatingProfile($owner)) {
            throw new \DomainException(self::NO_ACTIVE_RATING_PLAN_MSG);
        }

        $subject = $owner->getCgrSubject();
        $brandTenant = $brand->getCgrTenant();

        $currency = $ratingProfile
            ->getRatingPlanGroup()
            ->getCurrency();

        if (!$currency) {
            $currency = $brand->getCurrency();
        }

        return $this->simulateCall(
            $duration,
            $brandTenant,
            $subject,
            $phoneNumber,
            $currency
        );
    }

    private function hasActiveRatingProfile(CompanyInterface|CarrierInterface $owner): bool
    {
        $now = new \DateTime('now', new \DateTimeZone('UTC'));
        $criteria = Criteria::create()
            ->where(Criteria::expr()->isNull('routingTag'))
            ->andWhere(Criteria::expr()->lte('activationTime', $now));

        return count($owner->getRatingProfiles($criteria)) > 0;
    }

    protected function simulateCall(int $duration, string $brandTenant, string $subject, string $phone, CurrencyInterface $currency): TarificationInfo
    {
        try {
            $simulatedCall = $this
                ->billingService
                ->simulateCallByRatingProfile(
                    $brandTenant,
                    $subject,
                    $phone,
                    $duration
                );

            return TarificationInfo::fromSimulatedCall(
                $simulatedCall,
                $currency->getSymbol()
            );
        } catch (\Exception $e) {
            $message = match ($e->getMessage()) {
                SimulatedCall::ERROR_UNAUTHORIZED_DESTINATION_MSG => self::UNAUTHORIZED_DESTINATION_MSG,
                SimulatedCall::ERROR_RATING_PLAN_NOT_FOUND_MSG => self::NO_ACTIVE_RATING_PLAN_MSG,
                default => 'Unexpected error: ' . $e->getMessage(),
            };

            throw new \DomainException($message);
        }
    }
}
