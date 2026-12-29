# Changelog

## 1.0.0 - 2026-12-29

- First release: OpenSearch clients configured under `catlyn_open_search_client.clients`, as services `catlyn.open_search_client.<name>`; `default` is autowired as `OpenSearch\Client`.
- Accepts the configuration of `pimcore/opensearch-client` 1.x under the new root key.
- Failover between several hosts; basic authentication, client certificates, CA bundle, SigV4 for Amazon OpenSearch Service.
- Timeout and retries per client.
- `catlyn:opensearch:ping` and the `ClusterHealth` service with readable connection errors.
- Built on the PSR-18 transport of opensearch-php 2.4+ with Symfony's HTTP client.
