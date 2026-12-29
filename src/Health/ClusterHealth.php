<?php

declare(strict_types=1);

namespace Catlyn\OpenSearchClientBundle\Health;

use OpenSearch\Client;

/**
 * Asks a cluster for its name, version and health, and turns every failure into a readable message.
 */
final class ClusterHealth
{
    public function check(Client $client): HealthResult
    {
        try {
            $info = $client->info();
            $health = $client->cluster()->health();
        } catch (\Throwable $e) {
            return HealthResult::failed(self::explain($e));
        }

        return new HealthResult(
            ok: ($health['status'] ?? 'red') !== 'red',
            clusterName: (string) ($info['cluster_name'] ?? $health['cluster_name'] ?? ''),
            version: (string) ($info['version']['number'] ?? ''),
            status: (string) ($health['status'] ?? 'unknown'),
            nodes: (int) ($health['number_of_nodes'] ?? 0),
            message: ($health['status'] ?? 'red') === 'red' ? 'The cluster status is red: some primary shards are not available.' : '',
        );
    }

    public static function explain(\Throwable $e): string
    {
        $message = $e->getMessage();
        $class = $e::class;

        return match (true) {
            str_contains($class, 'Unauthorized') || str_contains($message, '401') => 'The cluster refused the credentials (401). Check username and password.',
            str_contains($class, 'Forbidden') || str_contains($message, '403') => 'The credentials have no access to this cluster (403).',
            str_contains($message, 'timed out') || str_contains($message, 'Timeout') => 'The cluster did not answer in time. Check the host, the port and the timeout option.',
            str_contains($message, 'resolve host') || str_contains($message, 'Could not resolve') => 'The host name cannot be resolved. Check the hosts option.',
            str_contains($message, 'Connection refused') || str_contains($message, 'Failed to connect') => 'Nothing answers on that host and port. Is OpenSearch running?',
            str_contains($message, 'SSL') || str_contains($message, 'certificate') => 'The TLS connection failed: ' . $message,
            default => $message,
        };
    }
}
