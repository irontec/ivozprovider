<?php

declare(strict_types=1);

namespace Ivoz\Provider\Domain\Service\Click2Call;

/**
 * Asterisk Originate that rings the user terminal first and, once answered,
 * calls the destination through the click2dial dialplan
 */
final class Click2CallOriginate
{
    public const USER_CONTEXT = 'click2dial-user';
    public const TARGET_CONTEXT = 'click2dial-target';
    public const DIAL_TIMEOUT_SECONDS = 30;
    public const MAX_DURATION_MS = 10800000;

    public function __construct(
        private string $destination,
        private string $extension,
        private string $endpoint,
        private int $brandId,
        private int $companyId,
        private string $iden
    ) {
    }

    /**
     * Leg 1 rings the user: the users proxy takes the channel extension
     * (X-Info-Callee) as the caller and the From number (ORIGINATE_EXTEN) as
     * the callee, and answers it back as X-Info-Target to dial leg 2
     */
    public function getChannel(): string
    {
        return 'Local/' . $this->extension . '@' . self::USER_CONTEXT . '/n';
    }

    public function getExten(): string
    {
        return $this->destination;
    }

    public function getContext(): string
    {
        return self::TARGET_CONTEXT;
    }

    public function getPriority(): int
    {
        return 1;
    }

    public function getCallerId(): string
    {
        return $this->extension;
    }

    public function getTimeoutMs(): int
    {
        return self::DIAL_TIMEOUT_SECONDS * 1000;
    }

    public function getChannelId(): string
    {
        return $this->iden;
    }

    public function getOtherChannelId(): string
    {
        return $this->iden . '-2';
    }

    /**
     * Channel variables. The __ prefix makes them inheritable, so that the
     * dialed channels can fill the X-Info-* headers
     *
     * @return array<string, string>
     */
    public function getVariables(): array
    {
        return [
            'C2DENDPOINT' => $this->endpoint,
            'ORIGINATE_EXTEN' => $this->destination,
            'DIAL_TIMEOUT' => (string) self::DIAL_TIMEOUT_SECONDS,
            'MAX_DURATION' => (string) self::MAX_DURATION_MS,
            'DIAL_DEF_OPTS' => '',
            'DIAL_OPTS' => '',
            '__BRANDID' => (string) $this->brandId,
            '__COMPANYID' => (string) $this->companyId,
            '__CLICK2DIALIDEN' => $this->iden,
        ];
    }
}
