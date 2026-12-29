<?php

declare(strict_types=1);

namespace Catlyn\OpenSearchClientBundle\Tests\Unit;

use Catlyn\OpenSearchClientBundle\OpenSearchClientFactory;
use OpenSearch\Client;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OpenSearchClientFactoryTest extends TestCase
{
    #[DataProvider('hosts')]
    public function testNormalizesHosts(string $host, string $expected): void
    {
        self::assertSame($expected, OpenSearchClientFactory::normalizeHost($host));
    }

    /** @return iterable<array{string, string}> */
    public static function hosts(): iterable
    {
        yield 'Pimcore default style' => ['opensearch:9200', 'http://opensearch:9200'];
        yield 'with scheme' => ['https://search.example.com:443', 'https://search.example.com:443'];
        yield 'trailing slash and spaces' => [' http://os:9200/ ', 'http://os:9200'];
    }

    public function testAnEmptyHostIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        OpenSearchClientFactory::normalizeHost('  ');
    }

    public function testHttpOptions(): void
    {
        $options = OpenSearchClientFactory::httpOptions([
            'timeout' => 10.0,
            'username' => 'admin',
            'password' => 'secret',
            'ssl_verification' => false,
            'ca_path' => '/certs/ca.pem',
            'ssl_cert' => '/certs/client.pem',
            'ssl_key' => '/certs/client.key',
            'ssl_password' => 'pw',
        ]);

        self::assertSame(10.0, $options['timeout']);
        self::assertSame(['admin', 'secret'], $options['auth_basic']);
        self::assertFalse($options['verify_peer']);
        self::assertFalse($options['verify_host']);
        self::assertSame('/certs/ca.pem', $options['cafile']);
        self::assertSame('/certs/client.pem', $options['local_cert']);
        self::assertSame('/certs/client.key', $options['local_pk']);
        self::assertSame('pw', $options['passphrase']);
        self::assertSame('application/json', $options['headers']['Content-Type'], 'OpenSearch refuses form-encoded bodies');
    }

    public function testNoCredentialsWithoutUsername(): void
    {
        self::assertArrayNotHasKey('auth_basic', OpenSearchClientFactory::httpOptions(['username' => null, 'password' => null]));
    }

    public function testCreatesAClientWithoutConnecting(): void
    {
        self::assertInstanceOf(Client::class, OpenSearchClientFactory::create(['hosts' => ['opensearch:9200', 'opensearch2:9200']]));
    }

    public function testNeedsAHost(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        OpenSearchClientFactory::create(['hosts' => []]);
    }

    public function testSigV4NeedsTheAwsSdk(): void
    {
        if (class_exists(\Aws\Signature\SignatureV4::class)) {
            self::markTestSkipped('aws/aws-sdk-php is installed');
        }
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('aws/aws-sdk-php');
        OpenSearchClientFactory::create(['hosts' => ['https://search.eu-central-1.es.amazonaws.com'], 'aws_region' => 'eu-central-1']);
    }
}
