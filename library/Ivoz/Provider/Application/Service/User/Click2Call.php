<?php

declare(strict_types=1);

namespace Ivoz\Provider\Application\Service\User;

use Ivoz\Provider\Domain\Model\Feature\Feature;
use Ivoz\Provider\Domain\Model\User\UserInterface;
use Ivoz\Provider\Domain\Service\Click2Call\ApplicationServerResolverInterface;
use Ivoz\Provider\Domain\Service\Click2Call\CallOriginatorInterface;
use Ivoz\Provider\Domain\Service\Click2Call\Click2CallOriginate;
use Ivoz\Provider\Domain\Service\Click2Call\Click2CallTimeoutException;
use Psr\Log\LoggerInterface;

class Click2Call
{
    private const DEADLINE_SECONDS = 20;
    private const IDEN_LENGTH = 16;
    private const IDEN_ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
    private const DESTINATION_REGEXP = '/^[0-9+*]{1,32}$/D';

    public function __construct(
        private ApplicationServerResolverInterface $applicationServerResolver,
        private CallOriginatorInterface $callOriginator,
        private LoggerInterface $logger
    ) {
    }

    /**
     * @throws \DomainException
     */
    public function execute(UserInterface $user, string $destination, float $startedAt): string
    {
        $company = $user->getCompany();
        if (!$company->hasFeatureByIden(Feature::CLICK2CALL_IDEN)) {
            throw new \DomainException('Click2call feature is not enabled', 403);
        }

        $psEndpoint = $user->getTerminal()?->getPsEndpoint();
        if (!$psEndpoint) {
            throw new \DomainException('User has no terminal', 403);
        }

        $extension = $user->getExtension();
        if (!$extension) {
            throw new \DomainException('User has no extension', 403);
        }

        if (!preg_match(self::DESTINATION_REGEXP, $destination)) {
            throw new \DomainException('Invalid destination', 400);
        }

        $deadline = $startedAt + self::DEADLINE_SECONDS;
        $iden = $this->generateIden();
        $companyId = (int) $company->getId();

        try {
            $host = $this->applicationServerResolver->resolveHost($companyId);
            if (is_null($host)) {
                throw new \DomainException('No application server available for this company yet', 503);
            }

            if (microtime(true) >= $deadline) {
                throw new Click2CallTimeoutException('Deadline exceeded resolving the application server');
            }

            $this->callOriginator->originate(
                $host,
                new Click2CallOriginate(
                    $destination,
                    $extension->getNumber(),
                    $psEndpoint->getSorceryId(),
                    (int) $company->getBrand()->getId(),
                    $companyId,
                    $iden
                ),
                $deadline
            );
        } catch (Click2CallTimeoutException $e) {
            $this->logFailure($user, $destination, $e);
            throw new \DomainException('Timeout originating the call', 504, $e);
        } catch (\RuntimeException $e) {
            $this->logFailure($user, $destination, $e);
            throw new \DomainException('Could not originate the call', 502, $e);
        }

        return $iden;
    }

    private function logFailure(UserInterface $user, string $destination, \RuntimeException $e): void
    {
        $this->logger->error(sprintf(
            'Click2call failed: user=%d company=%d dst=%s error=%s',
            (int) $user->getId(),
            (int) $user->getCompany()->getId(),
            $destination,
            $e->getMessage()
        ));
    }

    private function generateIden(): string
    {
        $iden = '';
        $maxIndex = strlen(self::IDEN_ALPHABET) - 1;
        for ($i = 0; $i < self::IDEN_LENGTH; $i++) {
            $iden .= self::IDEN_ALPHABET[random_int(0, $maxIndex)];
        }

        return $iden;
    }
}
