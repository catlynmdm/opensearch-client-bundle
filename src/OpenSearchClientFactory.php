<?php

declare(strict_types=1);

namespace Catlyn\OpenSearchClientBundle;

use Catlyn\OpenSearchClientBundle\Http\FailoverHttpClient;
use OpenSearch\Aws\SigningClientFactory;
use OpenSearch\Client;
use OpenSearch\EndpointFactory;
use OpenSearch\RequestFactory;
use OpenSearch\Serializers\SmartSerializer;
use OpenSearch\TransportFactory;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpClient\Psr18Client;
use Symfony\Component\HttpClient\RetryableHttpClient;

/**
 * Builds an `OpenSearch\Client` from one entry of `catlyn_open_search_client.clients`, on the PSR-18 transport of
 * opensearch-php 2.4+ (the ClientBuilder is deprecated there and removed in 3.0) with Symfony's HTTP client.
 */
final class OpenSearchClientFactory
{
    /**
     * @param array<string, mixed> $config the processed configuration of one client
     */
    public static function create(array $config, ?LoggerInterface $logger = null): Client
    {
        $logger ??= new NullLogger();
        $hosts = array_map(self::normalizeHost(...), array_values($config['hosts'] ?? []));
        if ($hosts === []) {
            throw new \InvalidArgumentException('An OpenSearch client needs at least one host.');
        }

        $options = self::httpOptions($config);
        $clients = [];
        foreach ($hosts as $host) {
            $http = HttpClient::create()->withOptions(['base_uri' => $host] + $options);
            if (($config['retries'] ?? 0) > 0) {
                $http = new RetryableHttpClient($http, null, (int) $config['retries'], $logger);
            }
            $clients[] = new Psr18Client($http);
        }
        $httpClient = \count($clients) === 1 ? $clients[0] : new FailoverHttpClient($clients, $hosts, $logger);

        if (!empty($config['aws_region'])) {
            if (!class_exists(\Aws\Signature\SignatureV4::class)) {
                throw new \LogicException('SigV4 signing (aws_region) needs the AWS SDK: composer require aws/aws-sdk-php');
            }
            $aws = [
                'region' => $config['aws_region'],
                'service' => $config['aws_service'] ?? 'es',
                'host' => (string) parse_url($hosts[0], \PHP_URL_HOST),
            ];
            if (!empty($config['aws_key']) && !empty($config['aws_secret'])) {
                $aws['credentials'] = ['access_key' => $config['aws_key'], 'secret_key' => $config['aws_secret']];
            }
            $httpClient = (new SigningClientFactory(null, null, $logger))->create($httpClient, $aws);
        }

        $serializer = new SmartSerializer();
        $factory = $clients[0]; // Psr18Client is also the PSR-17 request, stream and URI factory
        $transport = (new TransportFactory())
            ->setHttpClient($httpClient)
            ->setRequestFactory(new RequestFactory($factory, $factory, $factory, $serializer))
            ->create();

        return new Client($transport, new EndpointFactory($serializer));
    }

    /**
     * "opensearch:9200" (the Pimcore default style) becomes "http://opensearch:9200".
     */
    public static function normalizeHost(string $host): string
    {
        $host = rtrim(trim($host), '/');
        if ($host === '') {
            throw new \InvalidArgumentException('An OpenSearch host is empty.');
        }

        return preg_match('#^https?://#i', $host) ? $host : 'http://' . $host;
    }

    /**
     * Symfony HTTP client options of one client.
     *
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    public static function httpOptions(array $config): array
    {
        // Symfony's timeout is the longest wait for any activity, connecting included. Without the JSON content type
        // Symfony sends request bodies as a form, which OpenSearch refuses (406).
        $options = [
            'timeout' => (float) ($config['timeout'] ?? 30.0),
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'User-Agent' => sprintf('catlyn-opensearch-client/%s opensearch-php/%s (PHP %s)', CatlynOpenSearchClientBundle::VERSION, Client::VERSION, \PHP_VERSION),
            ],
        ];
        if (isset($config['username']) && $config['username'] !== '') {
            $options['auth_basic'] = [(string) $config['username'], (string) ($config['password'] ?? '')];
        }
        if (isset($config['ssl_verification'])) {
            $options['verify_peer'] = (bool) $config['ssl_verification'];
            $options['verify_host'] = (bool) $config['ssl_verification'];
        }
        if (!empty($config['ca_path'])) {
            $options['cafile'] = (string) $config['ca_path'];
        }
        if (!empty($config['ssl_cert'])) {
            $options['local_cert'] = (string) $config['ssl_cert'];
        }
        if (!empty($config['ssl_key'])) {
            $options['local_pk'] = (string) $config['ssl_key'];
        }
        if (!empty($config['ssl_password'])) {
            $options['passphrase'] = (string) $config['ssl_password'];
        }

        return $options;
    }
}
