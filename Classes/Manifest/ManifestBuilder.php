<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Manifest;

/**
 * The REGINALD publisher manifest served at /.well-known/mx-cogs.json.
 *
 * REGINALD documents no schema for it (the schema URL its own plugin cites
 * returns 404), so the members follow what the official WordPress plugin
 * "MX Cogify" emits. Two members are added: content_provenance points to the
 * site's Content Provenance audit endpoint, document_uri to each page's
 * provenance record, so a consumer can find the signed records.
 */
final class ManifestBuilder
{
    public const MANIFEST_VERSION = '1.0';
    public const NAMESPACE_PATTERN = '/^[a-z0-9]+(-[a-z0-9]+)*$/';
    private const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

    /**
     * @param list<Cog> $cogs
     * @return array<string, mixed>
     */
    public function build(Publisher $publisher, array $cogs, \DateTimeImmutable $generatedAt, string $contentProvenanceUrl): array
    {
        $cogList = array_map($this->cog(...), $cogs);

        return [
            'manifest_version' => self::MANIFEST_VERSION,
            'publisher' => $this->withoutEmpty([
                'namespace' => $publisher->namespace,
                'name' => $publisher->name,
                'domain' => $publisher->domain,
                'contact' => $publisher->contact,
            ]),
            'content_provenance' => $contentProvenanceUrl,
            'cogs' => $cogList,
            'manifest_hash' => 'sha256:' . hash('sha256', json_encode($cogList, self::JSON_FLAGS)),
            'generated' => $generatedAt->format(\DateTimeInterface::ATOM),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cog(Cog $cog): array
    {
        return $this->withoutEmpty([
            'name' => $cog->name,
            'version' => '1.0.0',
            'description' => $cog->description,
            'canonical_url' => $cog->canonicalUrl,
            'category' => 'general',
            'tags' => $cog->tags,
            'type' => 'info-doc',
            'modified' => $cog->modified,
            'document_uri' => $cog->documentUri,
        ], keep: ['tags']);
    }

    /**
     * @param array<string, mixed> $members
     * @param list<string> $keep members kept even when empty
     * @return array<string, mixed>
     */
    private function withoutEmpty(array $members, array $keep = []): array
    {
        return array_filter(
            $members,
            static fn(mixed $value, string $key): bool => in_array($key, $keep, true) || ($value !== null && $value !== ''),
            ARRAY_FILTER_USE_BOTH
        );
    }
}
