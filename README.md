<p align="center">
  <picture>
    <source srcset="./docs/img/catlyn-logo-dark-bg.svg" media="(prefers-color-scheme: dark)" />
    <img src="./docs/img/catlyn-logo-light-bg.svg" alt="Catlyn" width="300" />
  </picture>
</p>

<h1 align="center">OpenSearch Client Bundle</h1>

<h3 align="center">OpenSearch clients for Catlyn: configure your clusters in YAML and use them as services</h3>

<p align="center">
  <a href="https://github.com/catlynmdm/opensearch-client-bundle/actions/workflows/ci.yaml"><img src="https://github.com/catlynmdm/opensearch-client-bundle/actions/workflows/ci.yaml/badge.svg" alt="CI" /></a>
  <a href="https://packagist.org/packages/catlyn/opensearch-client-bundle"><img src="https://img.shields.io/packagist/v/catlyn/opensearch-client-bundle?label=packagist&color=2ea44f" alt="Packagist" /></a>
  <a href="LICENSE.md"><img src="https://img.shields.io/badge/license-GPLv3-2ea44f" alt="GPLv3" /></a>
  <a href="https://github.com/catlynmdm/catlyn"><img src="https://img.shields.io/badge/Catlyn-1.x%20LTS-1d4ed8" alt="Catlyn 1.x LTS" /></a>
  <img src="https://img.shields.io/badge/PHP-8.5%20%7C%208.4-777BB4?logo=php&logoColor=white" alt="PHP 8.5 and 8.4" />
  <img src="https://img.shields.io/badge/OpenSearch-1.x%20%7C%202.x-005EB8?logo=opensearch&logoColor=white" alt="OpenSearch 1.x and 2.x" />
</p>

<p align="center">
  <a href="https://github.com/catlynmdm/catlyn"><b>Catlyn</b></a> ·
  <a href="https://docs.catlyn.io"><b>Documentation</b></a> ·
  <a href="https://catlyn.io"><b>Website</b></a> ·
  <a href="mailto:hello@catlyn.io"><b>hello@catlyn.io</b></a>
</p>

You configure one or more OpenSearch clusters in YAML. Each one becomes an `OpenSearch\Client` service that your own code and the [Catlyn Ecommerce Bundle](https://github.com/catlynmdm/ecommerce-bundle) can use.

It replaces `pimcore/opensearch-client`, which needs `pimcore/pimcore` and can't be installed with Catlyn. The options are the same, so moving a project over only means renaming the configuration key.

## What you get

- **Named clients:** `catlyn.open_search_client.<name>`. The client named `default` is also autowired as `OpenSearch\Client`.
- **Several hosts with failover:** when a host can't be reached, the next one is tried, and the client stays with the host that answered.
- **Security:**
  - basic authentication, client certificates, your own CA bundle, and switching off certificate checks for development
  - SigV4 signing for Amazon OpenSearch Service and Serverless (`aws/aws-sdk-php`)
- **Timeouts and retries** per client.
- **`catlyn:opensearch:ping`** prints the cluster name, version, status and nodes, or a readable reason why the cluster can't be reached.
- **A health check service** (`ClusterHealth`) for your own status pages.
- Built on the PSR-18 transport of opensearch-php 2.4+. The old `ClientBuilder` is deprecated there and removed in 3.0.

## Install

```bash
composer require catlyn/opensearch-client-bundle
```

Add the bundle to `config/bundles.php`:

```php
Catlyn\OpenSearchClientBundle\CatlynOpenSearchClientBundle::class => ['all' => true],
```

## Configure

```yaml
# config/packages/catlyn_open_search_client.yaml
catlyn_open_search_client:
    clients:
        default:
            hosts: ['%env(OPENSEARCH_HOST)%']          # e.g. http://opensearch:9200; several hosts for failover
            # username: '%env(OPENSEARCH_USER)%'
            # password: '%env(OPENSEARCH_PASSWORD)%'
            # ssl_verification: false                   # development clusters with a self-signed certificate
            # ca_path: '/etc/ssl/certs/opensearch-ca.pem'
            # timeout: 30                               # seconds
            # retries: 2
```

| Option | Default | Meaning |
|---|---|---|
| `hosts` | `['localhost:9200']` | Hosts with port. Without a scheme, `http://` is used. |
| `username`, `password` | none | Basic authentication. Leave them out for a cluster without security. |
| `ssl_verification` | `true` | Verify the server certificate. |
| `ca_path` | none | CA bundle used to verify the server certificate. |
| `ssl_cert`, `ssl_key`, `ssl_password` | none | Client certificate. |
| `aws_region`, `aws_service` | none, `es` | SigV4 signing for Amazon OpenSearch Service (`aoss` for Serverless). Needs `aws/aws-sdk-php`. |
| `aws_key`, `aws_secret` | none | SigV4 keys. Without them the default AWS credential chain is used (environment, profile, instance role). |
| `timeout` | `30` | Longest wait in seconds for a connection or for more of the answer. |
| `retries` | `0` | Extra tries per host on connection errors and temporary error answers (429, 502, 503, 504, and 500 for reads). |
| `logger_channel` | `catlyn.opensearch` | Monolog channel for failover and retry messages. |

Check the connection:

```bash
bin/console catlyn:opensearch:ping            # every client
bin/console catlyn:opensearch:ping default
```

## Use it

In your own services:

```php
use OpenSearch\Client;

final class ProductSearch
{
    public function __construct(private readonly Client $client) {}   // the "default" client

    public function find(string $text): array
    {
        return $this->client->search(['index' => 'products', 'body' => ['query' => ['match' => ['name' => $text]]]]);
    }
}
```

A client other than `default`:

```yaml
services:
    App\Search\LogSearch:
        arguments: ['@catlyn.open_search_client.logs']
```

With the Catlyn Ecommerce Bundle, give a tenant the client's service id:

```yaml
catlyn_ecommerce:
    index_service:
        tenants:
            MyOpenSearchTenant:
                config_options:
                    opensearch_client_name: catlyn.open_search_client.default
```

Errors are exceptions from opensearch-php. For example, a missing document is an `OpenSearch\Exception\NotFoundHttpException`, and wrong credentials are an `UnauthorizedHttpException`.

## Moving from pimcore/opensearch-client

1. `composer remove pimcore/opensearch-client && composer require catlyn/opensearch-client-bundle`
2. In `config/bundles.php`, replace `PimcoreOpenSearchClientBundle` with `CatlynOpenSearchClientBundle`.
3. Rename the configuration root `pimcore_open_search_client` to `catlyn_open_search_client`. The options stay the same.
4. Rename service ids `pimcore.open_search_client.<name>` to `catlyn.open_search_client.<name>`.
5. Two differences:
   - Pimcore sent `admin` / `admin` as credentials when none were set. This bundle sends none, so set `username` and `password` if your cluster needs them.
   - `log_404_errors` is accepted but has no effect, because the client no longer logs answers.
6. The bundle uses opensearch-php's PSR-18 transport, which throws `OpenSearch\Exception\*HttpException` instead of the old `OpenSearch\Common\Exceptions\*` classes. Update any `catch` blocks in your code.

## Development

```bash
docker run --rm -it -v "$PWD":/app -w /app catlynmdm/php:8.5 composer install
docker run --rm -it -v "$PWD":/app -w /app catlynmdm/php:8.5 vendor/bin/phpunit --testsuite unit
# against a real cluster:
docker run --rm -it -v "$PWD":/app -w /app -e OPENSEARCH_URL=http://host.docker.internal:9200 catlynmdm/php:8.5 vendor/bin/phpunit
```

## License

GNU General Public License version 3. See [LICENSE.md](LICENSE.md).
