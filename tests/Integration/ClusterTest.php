<?php

declare(strict_types=1);

namespace Catlyn\OpenSearchClientBundle\Tests\Integration;

use Catlyn\OpenSearchClientBundle\Health\ClusterHealth;
use Catlyn\OpenSearchClientBundle\OpenSearchClientFactory;
use OpenSearch\Client;
use OpenSearch\Exception\NotFoundHttpException;
use PHPUnit\Framework\TestCase;

/**
 * Against a real cluster: OPENSEARCH_URL=http://localhost:9200 vendor/bin/phpunit --testsuite integration
 */
final class ClusterTest extends TestCase
{
    private Client $client;
    private string $index;

    protected function setUp(): void
    {
        $url = getenv('OPENSEARCH_URL');
        if (!$url) {
            self::markTestSkipped('Set OPENSEARCH_URL to run the integration tests.');
        }
        // A host that does not exist first: the client must fail over to the real one.
        $this->client = OpenSearchClientFactory::create(['hosts' => ['http://no-such-host.invalid:9200', $url], 'timeout' => 5.0]);
        $this->index = 'catlyn-os-client-test-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        if (isset($this->client) && $this->client->indices()->exists(['index' => $this->index])) {
            $this->client->indices()->delete(['index' => $this->index]);
        }
    }

    public function testHealth(): void
    {
        $result = (new ClusterHealth())->check($this->client);

        self::assertTrue($result->ok, $result->message);
        self::assertNotSame('', $result->version);
    }

    public function testIndexAndSearch(): void
    {
        $this->client->index(['index' => $this->index, 'id' => 'p1', 'body' => ['name' => 'Feather Chair 18"', 'price' => 649], 'refresh' => true]);

        $hits = $this->client->search(['index' => $this->index, 'body' => ['query' => ['match' => ['name' => 'chair']]]]);

        self::assertSame(1, $hits['hits']['total']['value']);
        self::assertSame('p1', $hits['hits']['hits'][0]['_id']);
    }

    public function testAMissingDocumentIsANotFoundHttpException(): void
    {
        $this->client->indices()->create(['index' => $this->index]);

        $this->expectException(NotFoundHttpException::class);
        $this->client->get(['index' => $this->index, 'id' => 'none']);
    }
}
