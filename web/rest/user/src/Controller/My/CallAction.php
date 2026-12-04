<?php

namespace Controller\My;

use ApiPlatform\Core\Exception\ResourceClassNotFoundException;
use Ivoz\Provider\Application\Service\User\Click2Call;
use Ivoz\Provider\Domain\Model\User\UserInterface;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class CallAction
{
    public function __construct(
        private TokenStorageInterface $tokenStorage,
        private Click2Call $click2Call
    ) {
    }

    /**
     * Returns the shape of Model\Click2Call as plain JSON: API Platform would
     * look for an item route to build its IRI
     */
    public function __invoke(Request $request): JsonResponse
    {
        $startedAt = (float) $request->server->get(
            'REQUEST_TIME_FLOAT',
            microtime(true)
        );

        $token =  $this->tokenStorage->getToken();
        if (!$token || !$token->getUser()) {
            throw new ResourceClassNotFoundException('User not found');
        }

        /** @var UserInterface $user */
        $user = $token->getUser();

        $iden = $this->click2Call->execute(
            $user,
            $this->getDestination($request),
            $startedAt
        );

        return new JsonResponse([
            'iden' => $iden,
        ]);
    }

    private function getDestination(Request $request): string
    {
        try {
            $destination = $request->toArray()['destination'] ?? null;
        } catch (JsonException $e) {
            $destination = null;
        }

        if (!is_string($destination)) {
            throw new \DomainException('Invalid destination', 400);
        }

        return $destination;
    }
}
