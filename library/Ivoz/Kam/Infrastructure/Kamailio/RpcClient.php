<?php

namespace Ivoz\Kam\Infrastructure\Kamailio;

use Graze\GuzzleHttp\JsonRpc\Client;
use Graze\GuzzleHttp\JsonRpc\Message\MessageFactory;
use GuzzleHttp\Client as HttpClient;

class RpcClient extends Client
{
    /**
     * Seconds. A proxy that accepts the connection and never answers must not hang the caller.
     * Callers may override them through $config.
     */
    public const DEFAULT_CONNECT_TIMEOUT = 2;
    public const DEFAULT_TIMEOUT = 5;

    /**
     * @param  string $uri
     */
    public static function factory($uri, array $config = []): static
    {
        $config = array_merge(
            [
                'connect_timeout' => self::DEFAULT_CONNECT_TIMEOUT,
                'timeout' => self::DEFAULT_TIMEOUT,
            ],
            $config
        );

        if (isset($config['message_factory'])) {
            $factory = $config['message_factory'];
            unset($config['message_factory']);
        } else {
            $factory = new MessageFactory();
        }

        return new static(
            new HttpClient(
                array_merge(
                    $config,
                    ['base_uri' => $uri,]
                )
            ),
            $factory
        );
    }
}
