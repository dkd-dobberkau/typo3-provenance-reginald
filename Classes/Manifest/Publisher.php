<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Manifest;

/**
 * The publisher block of the manifest: who answers for the listed pages.
 * The contact address is published, so it is optional.
 */
final readonly class Publisher
{
    public function __construct(
        public string $namespace,
        public string $name,
        public string $domain,
        public string $contact = '',
    ) {}
}
