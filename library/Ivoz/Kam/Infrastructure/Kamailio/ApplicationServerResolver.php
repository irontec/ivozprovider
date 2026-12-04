<?php

declare(strict_types=1);

namespace Ivoz\Kam\Infrastructure\Kamailio;

use Graze\GuzzleHttp\JsonRpc\Message\Response;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\ServerException;
use Ivoz\Provider\Domain\Service\Click2Call\ApplicationServerResolverInterface;
use Ivoz\Provider\Domain\Service\Click2Call\Click2CallTimeoutException;

/**
 * Asks the users proxy which application server handles the calls of a
 * company, as cached in its AsPerCompanyId htable
 */
class ApplicationServerResolver implements ApplicationServerResolverInterface
{
    private const METHOD = 'htable.get';
    private const HTABLE = 'AsPerCompanyId';
    private const MISSING_KEY_ERROR = "Key name doesn't exist in htable.";

    public function __construct(
        private RpcClient $rpcClient
    ) {
    }

    public function resolveHost(int $companyId): ?string
    {
        $request = $this->rpcClient->request(
            1,
            self::METHOD,
            [self::HTABLE, (string) $companyId]
        );

        try {
            /** @var Response $response */
            $response = $this->rpcClient->send($request);
        } catch (ConnectException $e) {
            $errno = $e->getHandlerContext()['errno'] ?? null;
            if ($errno === CURLE_OPERATION_TIMEDOUT) {
                throw new Click2CallTimeoutException(
                    'Users proxy RPC timed out: ' . $e->getMessage(),
                    0,
                    $e
                );
            }

            throw $e;
        } catch (ServerException $e) {
            // Kamailio answers RPC errors with HTTP 500: guzzle throws it
            // before the JSON-RPC response is built
            $httpResponse = $e->getResponse();
            if (is_null($httpResponse)) {
                throw $e;
            }

            $body = (string) $httpResponse->getBody();
            $json = json_decode($body, true);
            if (!is_array($json) || !isset($json['error'])) {
                throw $e;
            }

            $response = new Response(
                $httpResponse->getStatusCode(),
                $httpResponse->getHeaders(),
                $body
            );
        }

        if ($response->getRpcErrorCode()) {
            $errorMessage = $response->getRpcErrorMessage();
            if ($errorMessage === self::MISSING_KEY_ERROR) {
                return null;
            }

            throw new \RuntimeException(
                'Users proxy RPC error: ' . $errorMessage
            );
        }

        $result = $response->getRpcResult();
        $uri = $result['item']['value'] ?? null;
        if (!is_string($uri)) {
            throw new \RuntimeException(
                'Unexpected users proxy RPC response: ' . (string) $response->getBody()
            );
        }

        return $this->getHost($uri);
    }

    /**
     * sip:10.10.0.5:6060;transport=udp => 10.10.0.5
     */
    private function getHost(string $sipUri): string
    {
        $hostPort = (string) preg_replace('/^sips?:/', '', trim($sipUri));
        $hostPort = explode(';', $hostPort)[0];

        $matches = [];
        $matched = preg_match('/^(\[[^\]]+\]|[^:]+)(:\d+)?$/D', $hostPort, $matches);
        if (!$matched) {
            throw new \RuntimeException(
                'Unexpected application server URI: ' . $sipUri
            );
        }

        return $matches[1];
    }
}
