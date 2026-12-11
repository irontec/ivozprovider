<?php

namespace Ivoz\Provider\Domain\Service\Brand;

use Ivoz\Kam\Domain\Service\UsersClientInterface;
use Ivoz\Provider\Domain\Model\Brand\BrandInterface;

class SendUsersDialplanReloadRequest implements BrandLifecycleEventHandlerInterface
{
    public const ON_COMMIT_PRIORITY = self::PRIORITY_HIGH;

    public function __construct(
        private UsersClientInterface $usersClient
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

    public function execute(BrandInterface $brand): void
    {
        $wasRemoved = $brand->hasBeenDeleted();
        if (!$wasRemoved) {
            return;
        }

        $this->usersClient->reloadDialplan();
    }
}
