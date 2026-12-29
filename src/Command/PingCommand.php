<?php

declare(strict_types=1);

namespace Catlyn\OpenSearchClientBundle\Command;

use Catlyn\OpenSearchClientBundle\DependencyInjection\CatlynOpenSearchClientExtension;
use Catlyn\OpenSearchClientBundle\Health\ClusterHealth;
use OpenSearch\Client;
use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'catlyn:opensearch:ping', description: 'Connects to an OpenSearch client and prints the cluster name, version and health')]
final class PingCommand extends Command
{
    /**
     * @param list<string> $clientNames
     */
    public function __construct(
        private readonly ContainerInterface $clients,
        private readonly array $clientNames,
        private readonly ClusterHealth $health,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('client', InputArgument::OPTIONAL, 'Client name; all clients when left out');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $names = $input->getArgument('client') ? [(string) $input->getArgument('client')] : $this->clientNames;
        if ($names === []) {
            $io->warning('No client is configured. Add one under catlyn_open_search_client.clients.');

            return Command::FAILURE;
        }

        $failed = false;
        foreach ($names as $name) {
            $id = CatlynOpenSearchClientExtension::CLIENT_SERVICE_PREFIX . $name;
            if (!$this->clients->has($id)) {
                $io->error(sprintf('There is no client "%s". Configured: %s', $name, implode(', ', $this->clientNames) ?: 'none'));
                $failed = true;
                continue;
            }
            /** @var Client $client */
            $client = $this->clients->get($id);
            $result = $this->health->check($client);
            if ($result->clusterName === '' && !$result->ok) {
                $io->error(sprintf('%s: %s', $name, $result->message));
                $failed = true;
                continue;
            }
            $io->definitionList(
                ['Client' => $name],
                ['Cluster' => $result->clusterName],
                ['Version' => $result->version],
                ['Status' => $result->status],
                ['Nodes' => (string) $result->nodes],
            );
            if (!$result->ok) {
                $io->warning($result->message);
                $failed = true;
            }
        }

        return $failed ? Command::FAILURE : Command::SUCCESS;
    }
}
