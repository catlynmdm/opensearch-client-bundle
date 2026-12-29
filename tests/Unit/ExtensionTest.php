<?php

declare(strict_types=1);

namespace Catlyn\OpenSearchClientBundle\Tests\Unit;

use Catlyn\OpenSearchClientBundle\Command\PingCommand;
use Catlyn\OpenSearchClientBundle\DependencyInjection\CatlynOpenSearchClientExtension;
use OpenSearch\Client;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class ExtensionTest extends TestCase
{
    public function testRegistersOneServicePerClientAndAutowiresTheDefault(): void
    {
        $container = $this->load(['clients' => ['default' => ['hosts' => ['opensearch:9200']], 'logs' => ['hosts' => ['logs:9200'], 'logger_channel' => 'search_logs']]]);

        self::assertTrue($container->hasDefinition('catlyn.open_search_client.default'));
        self::assertTrue($container->hasDefinition('catlyn.open_search_client.logs'));
        self::assertSame('catlyn.open_search_client.default', (string) $container->getAlias(Client::class));
        self::assertSame([['channel' => 'search_logs']], $container->getDefinition('catlyn.open_search_client.logs')->getTag('monolog.logger'));
        self::assertTrue($container->getDefinition(PingCommand::class)->hasTag('console.command'));
    }

    public function testNoAutowiringWithoutADefaultClient(): void
    {
        $container = $this->load(['clients' => ['logs' => ['hosts' => ['logs:9200']]]]);

        self::assertFalse($container->hasAlias(Client::class));
    }

    public function testTheClientServiceIsBuilt(): void
    {
        $container = $this->load(['clients' => ['default' => ['hosts' => ['opensearch:9200']]]]);
        $container->compile();

        self::assertInstanceOf(Client::class, $container->get('catlyn.open_search_client.default'));
    }

    /**
     * @param array<string, mixed> $config
     */
    private function load(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $extension = new CatlynOpenSearchClientExtension();
        self::assertSame('catlyn_open_search_client', $extension->getAlias());
        $extension->load([$config], $container);

        return $container;
    }
}
