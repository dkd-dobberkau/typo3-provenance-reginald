<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Tests\Functional\Http;

use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequestContext;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class ManifestMiddlewareTest extends FunctionalTestCase
{
    private const SET = 'cms-provenance/provenance-reginald';

    protected array $coreExtensionsToLoad = ['seo'];

    protected array $testExtensionsToLoad = [
        'cms-provenance/provenance',
        'cms-provenance/provenance-reginald',
    ];

    // The testing framework turns the "hash" cache off; the manifest lives there.
    protected array $configurationToUseInTestInstance = [
        'SYS' => ['caching' => ['cacheConfigurations' => ['hash' => ['backend' => Typo3DatabaseBackend::class]]]],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Pages.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/SecondSite.csv');
        $siteWriter = $this->get(SiteWriter::class);
        $siteWriter->createNewBasicSite('main', 1, 'https://example.org/', [self::SET]);
        $siteWriter->createNewBasicSite('second', 20, 'https://second.example/', [self::SET]);
        $this->setSettings('main', ['namespace' => 'example', 'publisherName' => 'Example Ltd']);
        $this->setSettings('second', []);
    }

    #[Test]
    public function servesManifestForConfiguredSite(): void
    {
        $response = $this->request('https://example.org/.well-known/mx-cogs.json');
        $manifest = $this->json($response);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json; charset=utf-8', $response->getHeaderLine('Content-Type'));
        self::assertSame('*', $response->getHeaderLine('Access-Control-Allow-Origin'));
        self::assertSame('public, max-age=3600', $response->getHeaderLine('Cache-Control'));
        self::assertSame(['namespace' => 'example', 'name' => 'Example Ltd', 'domain' => 'example.org'], $manifest['publisher']);
        self::assertSame('https://example.org/.well-known/content-provenance', $manifest['content_provenance']);
        self::assertSame(['visible', 'a-b-c', 'a-b-c-8'], array_column($manifest['cogs'], 'name'));
        self::assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d[+-]\d\d:\d\d$/', $manifest['generated']);
    }

    #[Test]
    public function manifestIsCachedUntilAListedPageChanges(): void
    {
        $url = 'https://example.org/.well-known/mx-cogs.json';
        self::assertSame('D', $this->json($this->request($url))['cogs'][0]['description']);

        $this->get(ConnectionPool::class)->getConnectionForTable('pages')->update('pages', ['description' => 'Changed'], ['uid' => 2]);
        self::assertSame('D', $this->json($this->request($url))['cogs'][0]['description']);

        $this->get(CacheManager::class)->flushCachesInGroupByTags('pages', ['pageId_2']);
        self::assertSame('Changed', $this->json($this->request($url))['cogs'][0]['description']);
    }

    #[Test]
    public function previewWithSimulatedTimeDoesNotPublishScheduledPages(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/ScheduledPage.csv');
        $embargoed = 'urn:uuid:00000000-0000-4000-8000-000000000013';

        $preview = $this->executeFrontendSubRequest(
            new InternalRequest('https://example.org/.well-known/mx-cogs.json?ADMCMD_simTime=2100000000'),
            (new InternalRequestContext())->withBackendUserId(1)
        );
        self::assertNotContains($embargoed, array_column($this->json($preview)['cogs'], 'document_uri'));

        // nor through the cache, for everyone else
        $anonymous = $this->request('https://example.org/.well-known/mx-cogs.json');
        self::assertNotContains($embargoed, array_column($this->json($anonymous)['cogs'], 'document_uri'));
    }

    #[Test]
    public function headIsAnswered(): void
    {
        self::assertSame(200, $this->request('https://example.org/.well-known/mx-cogs.json', 'HEAD')->getStatusCode());
    }

    #[Test]
    public function passesThroughWithoutNamespace(): void
    {
        $response = $this->request('https://second.example/.well-known/mx-cogs.json');

        self::assertSame(404, $response->getStatusCode());
        self::assertStringNotContainsString('manifest_version', (string)$response->getBody());
    }

    #[Test]
    public function rejectsInvalidNamespace(): void
    {
        $this->setSettings('second', ['namespace' => 'Bad_NS']);

        self::assertSame(404, $this->request('https://second.example/.well-known/mx-cogs.json')->getStatusCode());
    }

    #[Test]
    public function siteWithoutHostInItsBaseHasNoManifest(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/HostlessSite.csv');
        $this->get(SiteWriter::class)->createNewBasicSite('hostless', 40, '/', [self::SET]);
        $this->setSettings('hostless', ['namespace' => 'hostless']);

        // Any Host header reaches a base without host; it must not name the publisher.
        $response = $this->request('https://attacker.test/.well-known/mx-cogs.json');

        self::assertSame(404, $response->getStatusCode());
        self::assertStringNotContainsString('attacker.test', (string)$response->getBody());
    }

    #[Test]
    public function publisherNameFallsBackToSiteIdentifier(): void
    {
        $this->setSettings('second', ['namespace' => 'second']);

        self::assertSame('second', $this->json($this->request('https://second.example/.well-known/mx-cogs.json'))['publisher']['name']);
    }

    #[Test]
    public function listsOnlyOwnTree(): void
    {
        $this->setSettings('second', ['namespace' => 'second']);
        $manifest = $this->json($this->request('https://second.example/.well-known/mx-cogs.json'));

        self::assertSame('second.example', $manifest['publisher']['domain']);
        self::assertSame(['second-page'], array_column($manifest['cogs'], 'name'));
        self::assertSame('https://second.example/second-page', $manifest['cogs'][0]['canonical_url']);
    }

    #[Test]
    public function rejectsPost(): void
    {
        $response = $this->request('https://example.org/.well-known/mx-cogs.json', 'POST');

        self::assertSame(405, $response->getStatusCode());
        self::assertSame('GET, HEAD', $response->getHeaderLine('Allow'));
    }

    #[Test]
    public function otherPathsAreNotTouched(): void
    {
        $response = $this->request('https://example.org/.well-known/mx-cogs.json.bak');

        self::assertStringNotContainsString('manifest_version', (string)$response->getBody());
    }

    /**
     * @param array<string, string> $settings
     */
    private function setSettings(string $site, array $settings): void
    {
        $this->get(SiteWriter::class)->writeSettings($site, $settings === [] ? [] : ['provenance' => ['reginald' => $settings]]);
        // Site settings are cached across the tests of this class.
        $this->get(CacheManager::class)->flushCaches();
    }

    private function request(string $url, string $method = 'GET'): ResponseInterface
    {
        return $this->executeFrontendSubRequest((new InternalRequest($url))->withMethod($method));
    }

    /**
     * @return array<string, mixed>
     */
    private function json(ResponseInterface $response): array
    {
        return json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }
}
