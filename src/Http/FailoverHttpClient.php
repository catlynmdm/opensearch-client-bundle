<?php

declare(strict_types=1);

namespace Catlyn\OpenSearchClientBundle\Http;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Sends each request to one host of the cluster; when a host cannot be reached it tries the next one and stays
 * with the host that answered. Answers with an error status (4xx, 5xx) are answers, not failures: they are
 * returned as they are.
 */
final class FailoverHttpClient implements ClientInterface
{
    private int $current = 0;

    /**
     * @param non-empty-list<ClientInterface> $clients one client per host, each resolving relative URIs against its host
     * @param list<string>                    $hosts   the host of each client, for log messages
     */
    public function __construct(
        private readonly array $clients,
        private readonly array $hosts = [],
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {
        if ($clients === []) {
            throw new \InvalidArgumentException('At least one host is required.');
        }
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $count = \count($this->clients);
        $failure = null;
        for ($attempt = 0; $attempt < $count; ++$attempt) {
            $index = ($this->current + $attempt) % $count;
            try {
                $response = $this->clients[$index]->sendRequest($request);
                $this->current = $index;

                return $response;
            } catch (NetworkExceptionInterface|ClientExceptionInterface $e) {
                $failure = $e;
                if ($count > 1) {
                    $this->logger->warning('OpenSearch host {host} cannot be reached, trying the next host: {message}', [
                        'host' => $this->hosts[$index] ?? (string) $index,
                        'message' => $e->getMessage(),
                    ]);
                }
            }
        }

        throw $failure;
    }
}
