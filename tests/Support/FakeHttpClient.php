<?php

declare(strict_types=1);

namespace Catlyn\OpenSearchClientBundle\Tests\Support;

use Http\Discovery\Psr17Factory;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * A PSR-18 client that answers from a list: a response, a status code with a JSON body, or "down" (a network error).
 */
final class FakeHttpClient implements ClientInterface
{
    /** @var list<RequestInterface> */
    public array $requests = [];

    /**
     * @param list<array{0: int, 1: array<string, mixed>}|string>|\Closure(RequestInterface): (array{0: int, 1: array<string, mixed>}|string) $answers
     */
    public function __construct(private array|\Closure $answers)
    {
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;
        $answer = $this->answers instanceof \Closure ? ($this->answers)($request) : (array_shift($this->answers) ?? [500, []]);
        if ($answer === 'down') {
            throw new class('Connection refused', $request) extends \RuntimeException implements NetworkExceptionInterface {
                public function __construct(string $message, private readonly RequestInterface $request)
                {
                    parent::__construct($message);
                }

                public function getRequest(): RequestInterface
                {
                    return $this->request;
                }
            };
        }
        $factory = new Psr17Factory();

        return $factory->createResponse($answer[0])
            ->withHeader('Content-Type', 'application/json')
            ->withBody($factory->createStream(json_encode($answer[1], \JSON_THROW_ON_ERROR)));
    }
}
