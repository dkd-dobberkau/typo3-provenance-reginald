<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Tests\Unit\Manifest;

use CmsProvenance\ProvenanceReginald\Manifest\Cog;
use CmsProvenance\ProvenanceReginald\Manifest\ManifestBuilder;
use CmsProvenance\ProvenanceReginald\Manifest\Publisher;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ManifestBuilderTest extends TestCase
{
    private const AUDIT = 'https://example.org/.well-known/content-provenance';

    #[Test]
    public function buildEmitsManifestMembers(): void
    {
        $manifest = $this->build(new Publisher('example', 'Example Ltd', 'example.org', 'team@example.org'), [$this->cog()]);

        self::assertSame(['manifest_version', 'publisher', 'content_provenance', 'cogs', 'manifest_hash', 'generated'], array_keys($manifest));
        self::assertSame('1.0', $manifest['manifest_version']);
        self::assertSame(
            ['namespace' => 'example', 'name' => 'Example Ltd', 'domain' => 'example.org', 'contact' => 'team@example.org'],
            $manifest['publisher']
        );
        self::assertSame(self::AUDIT, $manifest['content_provenance']);
        self::assertSame('2026-11-30T12:00:00+00:00', $manifest['generated']);
        self::assertSame([
            'name' => 'about-team',
            'version' => '1.0.0',
            'description' => 'Who we are.',
            'canonical_url' => 'https://example.org/about/team',
            'category' => 'general',
            'tags' => ['team', 'people'],
            'type' => 'info-doc',
            'modified' => '2026-11-13',
            'document_uri' => 'urn:uuid:d02f539f-07c2-482a-bef4-435f91895da9',
        ], $manifest['cogs'][0]);
    }

    #[Test]
    public function buildOmitsEmptyContactAndDescription(): void
    {
        $manifest = $this->build(new Publisher('example', 'Example Ltd', 'example.org'), [$this->cog(description: '', modified: null)]);

        self::assertArrayNotHasKey('contact', $manifest['publisher']);
        self::assertArrayNotHasKey('description', $manifest['cogs'][0]);
        self::assertArrayNotHasKey('modified', $manifest['cogs'][0]);
    }

    #[Test]
    public function manifestHashCoversCogs(): void
    {
        $manifest = $this->build(new Publisher('example', 'Example Ltd', 'example.org'), [$this->cog(), $this->cog(name: 'other')]);

        self::assertSame(
            'sha256:' . hash('sha256', json_encode($manifest['cogs'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)),
            $manifest['manifest_hash']
        );
    }

    #[Test]
    public function emptySiteHasEmptyCogList(): void
    {
        $manifest = $this->build(new Publisher('example', 'Example Ltd', 'example.org'), []);

        self::assertSame([], $manifest['cogs']);
        self::assertSame('sha256:' . hash('sha256', '[]'), $manifest['manifest_hash']);
    }

    #[Test]
    public function namespacePatternAcceptsOnlyLowercaseWordsWithSingleDashes(): void
    {
        foreach (['example', 'dkd-digital', 'a1-b2'] as $valid) {
            self::assertMatchesRegularExpression(ManifestBuilder::NAMESPACE_PATTERN, $valid);
        }
        foreach (['', 'Bad_NS', '-x', 'x-', 'a--b', 'ä'] as $invalid) {
            self::assertDoesNotMatchRegularExpression(ManifestBuilder::NAMESPACE_PATTERN, $invalid);
        }
    }

    /**
     * @param list<Cog> $cogs
     * @return array<string, mixed>
     */
    private function build(Publisher $publisher, array $cogs): array
    {
        return (new ManifestBuilder())->build($publisher, $cogs, new \DateTimeImmutable('2026-11-30T12:00:00+00:00'), self::AUDIT);
    }

    private function cog(string $name = 'about-team', string $description = 'Who we are.', ?string $modified = '2026-11-13'): Cog
    {
        return new Cog(
            $name,
            $description,
            'https://example.org/about/team',
            ['team', 'people'],
            $modified,
            'urn:uuid:d02f539f-07c2-482a-bef4-435f91895da9'
        );
    }
}
