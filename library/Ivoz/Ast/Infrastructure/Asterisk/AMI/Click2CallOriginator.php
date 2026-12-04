<?php

declare(strict_types=1);

namespace Ivoz\Ast\Infrastructure\Asterisk\AMI;

use Ivoz\Provider\Domain\Service\Click2Call\CallOriginatorInterface;
use Ivoz\Provider\Domain\Service\Click2Call\Click2CallOriginate;
use Ivoz\Provider\Domain\Service\Click2Call\Click2CallTimeoutException;

/**
 * Sends a single asynchronous Originate through the AMI of an application
 * server. Replies are matched by ActionID, skipping the events that Asterisk
 * may interleave (FullyBooted...). Every socket operation uses the time left
 * until the deadline as timeout.
 */
class Click2CallOriginator implements CallOriginatorInterface
{
    private const ETIMEDOUT = 110;

    public function __construct(
        private string $userName,
        private string $password,
        private string $port
    ) {
    }

    public function originate(string $host, Click2CallOriginate $originate, float $deadline): void
    {
        $socket = $this->connect($host, $deadline);

        try {
            // Banner: "Asterisk Call Manager/x.y.z"
            $this->readLine($socket, $deadline);

            $loginId = $this->newActionId();
            $this->write($socket, $deadline, [
                'Action' => 'Login',
                'ActionID' => $loginId,
                'Username' => $this->userName,
                'Secret' => $this->password,
            ]);
            $response = $this->readResponse($socket, $deadline, $loginId);
            if (!$this->isSuccess($response)) {
                throw new \RuntimeException(
                    'AMI login failed: ' . ($response['Message'] ?? 'unknown error')
                );
            }

            $originateId = $this->newActionId();
            $this->write(
                $socket,
                $deadline,
                $this->getOriginateAction($originate, $originateId)
            );

            try {
                $response = $this->readResponse($socket, $deadline, $originateId);
            } catch (Click2CallTimeoutException $e) {
                // The Originate has already been sent: it may have been queued
                throw new \RuntimeException(
                    'No AMI response to Originate: ' . $e->getMessage(),
                    0,
                    $e
                );
            }

            if (!$this->isSuccess($response)) {
                throw new \RuntimeException(
                    'AMI Originate rejected: ' . ($response['Message'] ?? 'unknown error')
                );
            }

            // Best effort
            @fwrite($socket, "Action: Logoff\r\n\r\n");
        } finally {
            fclose($socket);
        }
    }

    /**
     * @return resource
     */
    private function connect(string $host, float $deadline)
    {
        $address = sprintf('tcp://%s:%d', $host, (int) $this->port);
        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            $address,
            $errno,
            $errstr,
            $this->getTimeLeft($deadline)
        );

        if ($socket === false) {
            $message = sprintf('Could not connect to AMI at %s: %s (%d)', $address, $errstr, $errno);
            if ($errno === self::ETIMEDOUT) {
                throw new Click2CallTimeoutException($message);
            }

            throw new \RuntimeException($message);
        }

        return $socket;
    }

    /**
     * @param resource $socket
     * @param array<string, string|string[]> $action
     */
    private function write($socket, float $deadline, array $action): void
    {
        $this->getTimeLeft($deadline);

        $message = '';
        foreach ($action as $key => $values) {
            foreach ((array) $values as $value) {
                $message .= $key . ': ' . $value . "\r\n";
            }
        }
        $message .= "\r\n";

        $written = @fwrite($socket, $message);
        if ($written !== strlen($message)) {
            throw new \RuntimeException(
                'Could not write to AMI: ' . strtok($message, "\r")
            );
        }
    }

    /**
     * @param resource $socket
     * @return array<string, string>
     */
    private function readResponse($socket, float $deadline, string $actionId): array
    {
        while (true) {
            $message = $this->readMessage($socket, $deadline);
            if (($message['ActionID'] ?? null) === $actionId) {
                return $message;
            }
            // Event or reply to another action: skip it
        }
    }

    /**
     * @param resource $socket
     * @return array<string, string>
     */
    private function readMessage($socket, float $deadline): array
    {
        $message = [];
        while (true) {
            $line = $this->readLine($socket, $deadline);
            if ($line === '') {
                if (empty($message)) {
                    continue;
                }

                return $message;
            }

            $separator = strpos($line, ':');
            if ($separator === false) {
                continue;
            }

            $key = substr($line, 0, $separator);
            $message[$key] = trim(substr($line, $separator + 1));
        }
    }

    /**
     * @param resource $socket
     */
    private function readLine($socket, float $deadline): string
    {
        $timeLeft = $this->getTimeLeft($deadline);
        $seconds = (int) floor($timeLeft);
        stream_set_timeout(
            $socket,
            $seconds,
            (int) (($timeLeft - $seconds) * 1000000)
        );

        $line = fgets($socket);
        if ($line === false) {
            $metadata = stream_get_meta_data($socket);
            if ($metadata['timed_out']) {
                throw new Click2CallTimeoutException('AMI read timed out');
            }

            throw new \RuntimeException('AMI connection closed');
        }

        return rtrim($line, "\r\n");
    }

    /**
     * @throws Click2CallTimeoutException
     */
    private function getTimeLeft(float $deadline): float
    {
        $timeLeft = $deadline - microtime(true);
        if ($timeLeft <= 0) {
            throw new Click2CallTimeoutException('Click2call deadline exceeded');
        }

        return $timeLeft;
    }

    /**
     * @return array<string, string|string[]>
     */
    private function getOriginateAction(Click2CallOriginate $originate, string $actionId): array
    {
        $variables = [];
        foreach ($originate->getVariables() as $name => $value) {
            $variables[] = $name . '=' . $value;
        }

        return [
            'Action' => 'Originate',
            'ActionID' => $actionId,
            'Channel' => $originate->getChannel(),
            'Exten' => $originate->getExten(),
            'Context' => $originate->getContext(),
            'Priority' => (string) $originate->getPriority(),
            'CallerID' => $originate->getCallerId(),
            'Timeout' => (string) $originate->getTimeoutMs(),
            'Async' => 'true',
            'ChannelId' => $originate->getChannelId(),
            'OtherChannelId' => $originate->getOtherChannelId(),
            'Variable' => $variables,
        ];
    }

    /**
     * @param array<string, string> $response
     */
    private function isSuccess(array $response): bool
    {
        return ($response['Response'] ?? null) === 'Success';
    }

    private function newActionId(): string
    {
        return bin2hex(random_bytes(8));
    }
}
