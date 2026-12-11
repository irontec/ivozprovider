<?php

namespace Model\Dashboard;

use Ivoz\Api\Core\Annotation\AttributeDefinition;
use Ivoz\Provider\Domain\Model\Company\CompanyInterface;

/**
 * @codeCoverageIgnore
 */
class DashboardClientTypes
{
    /**
     * @var integer
     * @AttributeDefinition(type="int")
     */
    protected $vpbx;

    /**
     * @var integer
     * @AttributeDefinition(type="int")
     */
    protected $residential;

    /**
     * @var integer
     * @AttributeDefinition(type="int")
     */
    protected $retail;

    /**
     * @var integer
     * @AttributeDefinition(type="int")
     */
    protected $wholesale;

    public function __construct(
        int $vpbx = 0,
        int $residential = 0,
        int $retail = 0,
        int $wholesale = 0
    ) {
        $this->vpbx = $vpbx;
        $this->residential = $residential;
        $this->retail = $retail;
        $this->wholesale = $wholesale;
    }

    /**
     * @param array<string, int> $count number of companies indexed by type
     */
    public static function fromCount(array $count): self
    {
        return new self(
            $count[CompanyInterface::TYPE_VPBX] ?? 0,
            $count[CompanyInterface::TYPE_RESIDENTIAL] ?? 0,
            $count[CompanyInterface::TYPE_RETAIL] ?? 0,
            $count[CompanyInterface::TYPE_WHOLESALE] ?? 0
        );
    }

    public function getVpbx(): int
    {
        return $this->vpbx;
    }

    public function getResidential(): int
    {
        return $this->residential;
    }

    public function getRetail(): int
    {
        return $this->retail;
    }

    public function getWholesale(): int
    {
        return $this->wholesale;
    }
}
