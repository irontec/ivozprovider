<?php

namespace Model;

use Ivoz\Api\Core\Annotation\AttributeDefinition;

/**
 * @codeCoverageIgnore
 */
class Click2Call
{
    /**
     * @var string
     * @AttributeDefinition(type="string")
     */
    protected $iden;

    public function __construct(string $iden)
    {
        $this->iden = $iden;
    }

    public function getIden(): string
    {
        return $this->iden;
    }
}
