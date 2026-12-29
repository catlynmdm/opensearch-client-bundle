<?php

declare(strict_types=1);

namespace Catlyn\OpenSearchClientBundle;

use Catlyn\Extension\Bundle\AbstractCatlynBundle;

/**
 * OpenSearch clients from YAML (`catlyn_open_search_client.clients.<name>`), registered as the services
 * `catlyn.open_search_client.<name>`; the client named `default` is also autowired as `OpenSearch\Client`.
 */
final class CatlynOpenSearchClientBundle extends AbstractCatlynBundle
{
    public const VERSION = '1.0.0';

    public function getNiceName(): string
    {
        return 'Catlyn OpenSearch Client';
    }

    public function getDescription(): string
    {
        return 'OpenSearch clients configured in YAML, for your code and the Catlyn Ecommerce Bundle.';
    }

    public function getVersion(): string
    {
        return self::VERSION;
    }

    public function getPath(): string
    {
        return \dirname(__DIR__);
    }
}
