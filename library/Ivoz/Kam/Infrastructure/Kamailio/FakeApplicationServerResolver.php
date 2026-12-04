<?php

declare(strict_types=1);

namespace Ivoz\Kam\Infrastructure\Kamailio;

use Ivoz\Provider\Domain\Service\Click2Call\ApplicationServerResolverInterface;

class FakeApplicationServerResolver implements ApplicationServerResolverInterface
{
    public function resolveHost(int $companyId): ?string
    {
        return '127.0.0.1';
    }
}
