<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Tests\Functional\Manifest;

use CmsProvenance\ProvenanceReginald\Manifest\Cog;
use CmsProvenance\ProvenanceReginald\Manifest\CogCollector;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class CogCollectorTest extends FunctionalTestCase
{
    private const NOW = 1796000000;

    protected array $coreExtensionsToLoad = ['seo'];

    protected array $testExtensionsToLoad = [
        'cms-provenance/provenance',
        'cms-provenance/provenance-reginald',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Pages.csv');
        $this->get(SiteWriter::class)->createNewBasicSite('main', 1, 'https://example.org/');
    }

    #[Test]
    public function collectsOnlyPublicPagesWithRecord(): void
    {
        self::assertSame(
            ['urn:uuid:00000000-0000-4000-8000-000000000002', 'urn:uuid:00000000-0000-4000-8000-000000000007', 'urn:uuid:00000000-0000-4000-8000-000000000008'],
            array_map(static fn(Cog $cog): string => $cog->documentUri, $this->collect())
        );
    }

    #[Test]
    public function mapsPageFields(): void
    {
        [$visible, $flattened] = $this->collect();

        self::assertSame('visible', $visible->name);
        self::assertSame('D', $visible->description);
        self::assertSame(['x', 'y'], $visible->tags);
        self::assertSame('https://example.org/visible', $visible->canonicalUrl);
        // last substantive revision wins over first publication
        self::assertSame('2026-05-14', $visible->modified);

        // abstract wins over description, as for the MX summary
        self::assertSame('A', $flattened->description);
        self::assertSame([], $flattened->tags);
        // without a revision, the first publication date
        self::assertSame('2026-05-14', $flattened->modified);
    }

    #[Test]
    public function recordWithoutDatesHasNoModifiedDate(): void
    {
        self::assertNull($this->collect()[2]->modified);
    }

    #[Test]
    public function leavesOutPagesOfNestedSites(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/NestedSite.csv');
        $this->get(SiteWriter::class)->createNewBasicSite('nested', 30, 'https://nested.example/');

        $uris = array_map(static fn(Cog $cog): string => $cog->documentUri, $this->collect());

        self::assertNotContains('urn:uuid:00000000-0000-4000-8000-000000000030', $uris);
        self::assertNotContains('urn:uuid:00000000-0000-4000-8000-000000000031', $uris);
        self::assertCount(3, $uris);
    }

    #[Test]
    public function namesAreUnique(): void
    {
        $cogs = $this->collect();

        self::assertSame(['a-b-c', 'a-b-c-8'], [$cogs[1]->name, $cogs[2]->name]);
    }

    /**
     * @return list<Cog>
     */
    private function collect(): array
    {
        $site = $this->get(SiteFinder::class)->getSiteByIdentifier('main');

        return $this->get(CogCollector::class)->collect($site, new ServerRequest('https://example.org/'), self::NOW);
    }
}
