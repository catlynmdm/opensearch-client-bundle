<?php

declare(strict_types=1);

namespace Catlyn\OpenSearchClientBundle\DependencyInjection;

use Catlyn\OpenSearchClientBundle\Command\PingCommand;
use Catlyn\OpenSearchClientBundle\Health\ClusterHealth;
use Catlyn\OpenSearchClientBundle\OpenSearchClientFactory;
use OpenSearch\Client;
use Symfony\Component\DependencyInjection\Argument\ServiceLocatorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\DependencyInjection\ConfigurableExtension;

final class CatlynOpenSearchClientExtension extends ConfigurableExtension
{
    public const CLIENT_SERVICE_PREFIX = 'catlyn.open_search_client.';

    public function getAlias(): string
    {
        return Configuration::ROOT_NODE;
    }

    /**
     * @param array<string, mixed> $mergedConfig
     */
    protected function loadInternal(array $mergedConfig, ContainerBuilder $container): void
    {
        $locator = [];
        foreach ($mergedConfig['clients'] as $name => $config) {
            $id = self::CLIENT_SERVICE_PREFIX . $name;
            $definition = (new Definition(Client::class))
                ->setFactory([OpenSearchClientFactory::class, 'create'])
                ->setArguments([$config, new Reference('logger', ContainerBuilder::IGNORE_ON_INVALID_REFERENCE)])
                ->addTag('monolog.logger', ['channel' => $config['logger_channel']])
                ->setPublic(true);
            $container->setDefinition($id, $definition);
            $locator[$id] = new Reference($id);
        }
        if (isset($mergedConfig['clients']['default'])) {
            $container->setAlias(Client::class, self::CLIENT_SERVICE_PREFIX . 'default')->setPublic(true);
        }

        $container->setDefinition(ClusterHealth::class, new Definition(ClusterHealth::class))->setPublic(true);
        $container->setDefinition(PingCommand::class, (new Definition(PingCommand::class))
            ->setArguments([new ServiceLocatorArgument($locator), array_keys($mergedConfig['clients']), new Reference(ClusterHealth::class)])
            ->addTag('console.command'));
    }
}
