<?php

namespace Ivoz\Provider\Domain\Service\DdiProviderAddress;

use Ivoz\Kam\Domain\Service\TrunksClientInterface;
use Ivoz\Provider\Domain\Model\DdiProviderAddress\DdiProviderAddressInterface;

class SendTrunksAddressPermissionsReloadRequest implements DdiProviderAddressLifecycleEventHandlerInterface
{
    public const ON_COMMIT_PRIORITY = self::PRIORITY_NORMAL;

    public function __construct(
        private TrunksClientInterface $trunksClient
    ) {
    }

    /**
     * @return array<string, int>
     */
    public static function getSubscribedEvents()
    {
        return [
            self::EVENT_ON_COMMIT => self::ON_COMMIT_PRIORITY
        ];
    }

    public function execute(DdiProviderAddressInterface $ddiProviderAddress): void
    {
        $wasRemoved = $ddiProviderAddress->hasBeenDeleted();
        if (!$wasRemoved) {
            return;
        }

        $this->trunksClient->reloadAddressPermissions();
    }
}
