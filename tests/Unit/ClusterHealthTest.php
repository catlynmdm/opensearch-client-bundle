<?php

declare(strict_types=1);

namespace Catlyn\OpenSearchClientBundle\Tests\Unit;

use Catlyn\OpenSearchClientBundle\Health\ClusterHealth;
use Catlyn\OpenSearchClientBundle\Tests\Support\FakeHttpClient;
use OpenSearch\Client;
use OpenSearch\EndpointFactory;
use OpenSearch\RequestFactory;
use OpenSearch\Serializers\SmartSerializer;
use OpenSearch\TransportFactory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Symfony\Component\HttpClient\Psr18Client;

final class ClusterHealthTest extends TestCase
{
    public function testAHealthyCluster(): void
    {
        $result = (new ClusterHealth())->check($this->client('green'));

        self::assertTrue($result->ok);
        self::assertSame('shop-search', $result->clusterName);
        self::assertSame('2.19.1', $result->version);
        self::assertSame('green', $result->status);
        self::assertSame(3, $result->nodes);
        self::assertSame('', $result->message);
    }

    public function testARedClusterIsNotOk(): void
    {
        $result = (new ClusterHealth())->check($this->client('red'));

        self::assertFalse($result->ok);
        self::assertStringContainsString('red', $result->message);
    }

    public function testAnUnreachableCluster(): void
    {
        $result = (new ClusterHealth())->check($this->clientOn(new FakeHttpClient(['down', 'down'])));

        self::assertFalse($result->ok);
        self::assertSame('unreachable', $result->status);
        self::assertStringContainsString('Is OpenSearch running?', $result->message);
    }

    public function testWrongCredentials(): void
    {
        $result = (new ClusterHealth())->check($this->clientOn(new FakeHttpClient([[401, ['error' => 'Unauthorized']]])));

        self::assertFalse($result->ok);
        self::assertStringContainsString('credentials', $result->message);
    }

    private function client(string $status): Client
    {
        return $this->clientOn(new FakeHttpClient(static fn (RequestInterface $r) => str_contains($r->getUri()->getPath(), '_cluster/health')
            ? [200, ['cluster_name' => 'shop-search', 'status' => $status, 'number_of_nodes' => 3]]
            : [200, ['cluster_name' => 'shop-search', 'version' => ['number' => '2.19.1', 'distribution' => 'opensearch']]]));
    }

    private function clientOn(FakeHttpClient $http): Client
    {
        $serializer = new SmartSerializer();
        $factory = new Psr18Client();
        $transport = (new TransportFactory())
            ->setHttpClient($http)
            ->setRequestFactory(new RequestFactory($factory, $factory, $factory, $serializer))
            ->create();

        return new Client($transport, new EndpointFactory($serializer));
    }
}
