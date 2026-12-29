<?php

declare(strict_types=1);

namespace Catlyn\OpenSearchClientBundle\Tests\Unit;

use Catlyn\OpenSearchClientBundle\Http\FailoverHttpClient;
use Catlyn\OpenSearchClientBundle\Tests\Support\FakeHttpClient;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\NetworkExceptionInterface;
use Symfony\Component\HttpClient\Psr18Client;

final class FailoverHttpClientTest extends TestCase
{
    public function testUsesTheNextHostWhenOneIsDownAndStaysWithIt(): void
    {
        $first = new FakeHttpClient(['down', 'down']);
        $second = new FakeHttpClient([[200, ['n' => 1]], [200, ['n' => 2]]]);
        $client = new FailoverHttpClient([$first, $second], ['a', 'b']);

        self::assertSame('{"n":1}', (string) $client->sendRequest($this->request())->getBody());
        self::assertSame('{"n":2}', (string) $client->sendRequest($this->request())->getBody());
        self::assertCount(1, $first->requests, 'the host that answered is used for the next request');
        self::assertCount(2, $second->requests);
    }

    public function testAnErrorStatusIsAnAnswerNotAFailure(): void
    {
        $first = new FakeHttpClient([[503, ['error' => 'busy']]]);
        $second = new FakeHttpClient([[200, []]]);
        $client = new FailoverHttpClient([$first, $second]);

        self::assertSame(503, $client->sendRequest($this->request())->getStatusCode());
        self::assertCount(0, $second->requests);
    }

    public function testThrowsWhenNoHostAnswers(): void
    {
        $client = new FailoverHttpClient([new FakeHttpClient(['down']), new FakeHttpClient(['down'])]);

        $this->expectException(NetworkExceptionInterface::class);
        $client->sendRequest($this->request());
    }

    public function testNeedsAtLeastOneHost(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new FailoverHttpClient([]);
    }

    private function request(): \Psr\Http\Message\RequestInterface
    {
        return (new Psr18Client())->createRequest('GET', '/_cluster/health');
    }
}
