<?php

declare(strict_types=1);

namespace Catlyn\OpenSearchClientBundle\Health;

final readonly class HealthResult
{
    public function __construct(
        public bool $ok,
        public string $clusterName = '',
        public string $version = '',
        public string $status = '',
        public int $nodes = 0,
        public string $message = '',
    ) {
    }

    public static function failed(string $message): self
    {
        return new self(ok: false, status: 'unreachable', message: $message);
    }
}
