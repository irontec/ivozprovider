<?php

namespace spec\Ivoz\Provider\Domain\Service\FeaturesRelCompany;

use Ivoz\Provider\Domain\Model\Company\CompanyInterface;
use Ivoz\Provider\Domain\Model\Feature\Feature;
use Ivoz\Provider\Domain\Model\Feature\FeatureInterface;
use Ivoz\Provider\Domain\Model\FeaturesRelCompany\FeaturesRelCompanyInterface;
use Ivoz\Provider\Domain\Service\FeaturesRelCompany\CheckValidity;
use PhpSpec\ObjectBehavior;

class CheckValiditySpec extends ObjectBehavior
{
    protected $relCompany;
    protected $feature;
    protected $company;

    public function let(
        FeaturesRelCompanyInterface $relCompany,
        FeatureInterface $feature,
        CompanyInterface $company
    ) {
        $this->relCompany = $relCompany;
        $this->feature = $feature;
        $this->company = $company;

        $relCompany->getFeature()->willReturn($feature);
        $relCompany->getCompany()->willReturn($company);
    }

    function it_is_initializable()
    {
        $this->shouldHaveType(CheckValidity::class);
    }

    function it_allows_vpbx_only_features_in_vpbx_clients()
    {
        $this->company->getType()->willReturn(CompanyInterface::TYPE_VPBX);

        foreach ($this->vpbxOnlyFeatures() as $iden) {
            $this->feature->getIden()->willReturn($iden);
            $this->execute($this->relCompany);
        }
    }

    function it_rejects_vpbx_only_features_in_other_clients()
    {
        $otherTypes = [
            CompanyInterface::TYPE_RESIDENTIAL,
            CompanyInterface::TYPE_RETAIL,
            CompanyInterface::TYPE_WHOLESALE,
        ];

        foreach ($otherTypes as $type) {
            $this->company->getType()->willReturn($type);
            foreach ($this->vpbxOnlyFeatures() as $iden) {
                $this->feature->getIden()->willReturn($iden);
                $this
                    ->shouldThrow(\DomainException::class)
                    ->during('execute', [$this->relCompany]);
            }
        }
    }

    function it_allows_other_features_in_any_client()
    {
        $this->company->getType()->willReturn(CompanyInterface::TYPE_RESIDENTIAL);
        $this->feature->getIden()->willReturn(Feature::RECORDINGS_IDEN);

        $this->execute($this->relCompany);
    }

    function it_rejects_click2call_in_non_vpbx_clients()
    {
        $this->company->getType()->willReturn(CompanyInterface::TYPE_RETAIL);
        $this->feature->getIden()->willReturn(Feature::CLICK2CALL_IDEN);

        $this
            ->shouldThrow(new \DomainException('Click2call feature can only be assigned to vPBX clients'))
            ->during('execute', [$this->relCompany]);
    }

    /**
     * @return string[]
     */
    private function vpbxOnlyFeatures(): array
    {
        return [
            Feature::OPERATOR_PANEL_IDEN,
            Feature::WEBHOOKS_IDEN,
            Feature::CLICK2CALL_IDEN,
        ];
    }
}
