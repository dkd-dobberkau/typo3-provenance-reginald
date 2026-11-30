<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Manifest;

/**
 * One page as a REGINALD COG pointer: the registry stores the pointer, the
 * page itself stays on the publisher's site.
 */
final readonly class Cog
{
    /**
     * @param list<string> $tags
     * @param string|null $modified calendar date (Y-m-d) of the last substantive revision
     * @param string $documentUri the provenance record's @id, linking the COG to its record
     * @param int $pageUid not published; used for cache tags
     */
    public function __construct(
        public string $name,
        public string $description,
        public string $canonicalUrl,
        public array $tags,
        public ?string $modified,
        public string $documentUri,
        public int $pageUid = 0,
    ) {}
}
