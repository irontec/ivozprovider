<?php

declare(strict_types=1);

namespace Ivoz\Ast\Infrastructure\Asterisk\AMI;

use Ivoz\Provider\Domain\Service\Click2Call\CallOriginatorInterface;
use Ivoz\Provider\Domain\Service\Click2Call\Click2CallOriginate;

class FakeClick2CallOriginator implements CallOriginatorInterface
{
    public function originate(string $host, Click2CallOriginate $originate, float $deadline): void
    {
    }
}
