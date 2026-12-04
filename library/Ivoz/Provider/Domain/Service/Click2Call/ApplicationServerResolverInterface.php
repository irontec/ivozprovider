<?php

declare(strict_types=1);

namespace Ivoz\Provider\Domain\Service\Click2Call;

interface ApplicationServerResolverInterface
{
    /**
     * Host of the application server that handles the calls of a company,
     * or null when the proxy has not seen any call of that company yet
     *
     * @throws Click2CallTimeoutException when the proxy does not answer in time
     * @throws \RuntimeException on any other failure
     */
    public function resolveHost(int $companyId): ?string;
}
