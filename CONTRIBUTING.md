# Contributing

Thanks for helping. Bug reports and pull requests are welcome at
https://github.com/catlynmdm/opensearch-client-bundle.

## Before you open a pull request

- One change per pull request, with a short description of what and why.
- Add or update a test when you change behaviour.
- Never commit real cluster addresses or credentials. Unit tests use a fake HTTP client; the integration tests create
  and delete their own index.
- Contributions are accepted under the GNU General Public License version 3.

## Run the checks locally

The unit tests need no cluster.

```bash
docker run --rm -it -v "$PWD":/app -w /app catlynmdm/php:8.5 composer install
docker run --rm -it -v "$PWD":/app -w /app catlynmdm/php:8.5 vendor/bin/phpunit --testsuite unit
```

The integration tests need a running OpenSearch, for example:

```bash
docker run -d --name os -p 9200:9200 -e discovery.type=single-node -e DISABLE_SECURITY_PLUGIN=true opensearchproject/opensearch:2
docker run --rm -it -v "$PWD":/app -w /app -e OPENSEARCH_URL=http://host.docker.internal:9200 catlynmdm/php:8.5 vendor/bin/phpunit
```

CI runs both on every pull request.
