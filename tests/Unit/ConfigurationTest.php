<?php

declare(strict_types=1);

namespace Catlyn\OpenSearchClientBundle\Tests\Unit;

use Catlyn\OpenSearchClientBundle\DependencyInjection\Configuration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

final class ConfigurationTest extends TestCase
{
    public function testDefaults(): void
    {
        $config = $this->process(['clients' => ['default' => []]]);

        self::assertSame(['localhost:9200'], $config['clients']['default']['hosts']);
        self::assertSame('catlyn.opensearch', $config['clients']['default']['logger_channel']);
        self::assertNull($config['clients']['default']['username']);
        self::assertSame(30.0, $config['clients']['default']['timeout']);
    }

    /** A pimcore/opensearch-client configuration loads unchanged under the new root key. */
    public function testPimcoreConfigurationStillLoads(): void
    {
        $config = $this->process(['clients' => ['default' => [
            'hosts' => ['opensearch:9200'],
            'logger_channel' => 'pimcore.opensearch.default',
            'log_404_errors' => false,
            'username' => 'admin',
            'password' => 'admin',
            'ssl_verification' => false,
            'aws_region' => 'eu-central-1',
            'aws_service' => 'es',
        ]]]);

        self::assertSame(['opensearch:9200'], $config['clients']['default']['hosts']);
        self::assertFalse($config['clients']['default']['ssl_verification']);
        self::assertSame('eu-central-1', $config['clients']['default']['aws_region']);
    }

    public function testSeveralClients(): void
    {
        $config = $this->process(['clients' => ['default' => ['hosts' => ['a:9200']], 'logs' => ['hosts' => ['b:9200']]]]);

        self::assertSame(['default', 'logs'], array_keys($config['clients']));
    }

    public function testAClientNeedsAHost(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->process(['clients' => ['default' => ['hosts' => []]]]);
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    private function process(array $config): array
    {
        return (new Processor())->processConfiguration(new Configuration(), [$config]);
    }
}
