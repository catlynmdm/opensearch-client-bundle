<?php

declare(strict_types=1);

namespace Catlyn\OpenSearchClientBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * The options of `pimcore/opensearch-client` 1.x, so a project moving from Pimcore only renames the root key
 * `pimcore_open_search_client` to `catlyn_open_search_client`. Added: ca_path, timeout and retries.
 */
final class Configuration implements ConfigurationInterface
{
    public const ROOT_NODE = 'catlyn_open_search_client';

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(self::ROOT_NODE);
        /** @var ArrayNodeDefinition $root */
        $root = $treeBuilder->getRootNode();

        $root
            ->children()
                ->arrayNode('clients')
                    ->info('One entry per cluster. The client "default" is also autowired as OpenSearch\Client.')
                    ->useAttributeAsKey('name')
                    ->arrayPrototype()
                        ->children()
                            ->arrayNode('hosts')
                                ->info('Hosts with scheme and port, e.g. "http://opensearch:9200"')
                                ->scalarPrototype()->end()
                                ->defaultValue(['localhost:9200'])
                                ->requiresAtLeastOneElement()
                            ->end()
                            ->scalarNode('logger_channel')
                                ->info('Monolog channel for the client\'s log messages')
                                ->defaultValue('catlyn.opensearch')
                            ->end()
                            ->booleanNode('log_404_errors')
                                ->info('Accepted for configurations from pimcore/opensearch-client. The client no longer logs answers; a 404 is an OpenSearch\\Exception\\NotFoundHttpException.')
                                ->setDeprecated('catlyn/opensearch-client-bundle', '1.0', 'The option "%node%" has no effect: the client does not log answers.')
                            ->end()
                            ->scalarNode('username')
                                ->info('Basic authentication; leave empty for a cluster without security')
                                ->defaultNull()
                            ->end()
                            ->scalarNode('password')->defaultNull()->end()
                            ->scalarNode('ssl_key')->info('Path to a private key file (.key) for client certificates')->end()
                            ->scalarNode('ssl_cert')->info('Path to a PEM certificate file for client certificates')->end()
                            ->scalarNode('ssl_password')->info('Password of the key and certificate')->end()
                            ->booleanNode('ssl_verification')->info('Verify the server certificate (default: true)')->end()
                            ->scalarNode('ca_path')->info('Path to a CA bundle used to verify the server certificate')->end()
                            ->scalarNode('aws_region')->info('Amazon OpenSearch Service: region for SigV4 signing')->end()
                            ->scalarNode('aws_service')->info('Amazon OpenSearch Service: "es", or "aoss" for Serverless')->end()
                            ->scalarNode('aws_key')->info('SigV4 access key; without it the default AWS credential chain is used')->end()
                            ->scalarNode('aws_secret')->end()
                            ->floatNode('timeout')->info('Seconds to wait for a connection or for more of the answer')->defaultValue(30.0)->min(0)->end()
                            ->integerNode('retries')->info('Retries on connection errors (default: one per host)')->min(0)->end()
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
