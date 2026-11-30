<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Http;

use CmsProvenance\Provenance\Service\AbsoluteUrlResolver;
use CmsProvenance\Provenance\WellKnown\WellKnownRouter;
use CmsProvenance\ProvenanceReginald\Manifest\Cog;
use CmsProvenance\ProvenanceReginald\Manifest\CogCollector;
use CmsProvenance\ProvenanceReginald\Manifest\ManifestBuilder;
use CmsProvenance\ProvenanceReginald\Manifest\Publisher;
use CmsProvenance\ProvenanceReginald\Manifest\PublisherSettings;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Site\Entity\Site;

/**
 * Serves the REGINALD publisher manifest at /.well-known/mx-cogs.json for
 * every site that has a namespace. It is a path of its own: the Content
 * Provenance Specification forbids own sub-paths below
 * /.well-known/content-provenance.
 */
final readonly class ManifestMiddleware implements MiddlewareInterface
{
    public const PATH = '/.well-known/mx-cogs.json';
    private const ALLOWED_METHODS = 'GET, HEAD';
    private const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT;
    // As long as clients may cache it (Cache-Control below).
    private const LIFETIME = 3600;

    public function __construct(
        private PublisherSettings $publisherSettings,
        private CogCollector $cogCollector,
        private ManifestBuilder $manifestBuilder,
        private AbsoluteUrlResolver $urlResolver,
        private Context $context,
        private CacheManager $cacheManager,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $site = $request->getAttribute('site');
        if ($request->getUri()->getPath() !== self::PATH || !$site instanceof Site) {
            return $handler->handle($request);
        }
        $publisher = $this->publisherSettings->fromSite($site, $request);
        if ($publisher === null) {
            return $handler->handle($request);
        }
        if (!in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return (new JsonResponse(['error' => 'method not allowed'], 405))->withHeader('Allow', self::ALLOWED_METHODS);
        }

        return (new JsonResponse($this->manifest($site, $publisher, $request), 200, [], self::JSON_FLAGS))
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withHeader('Access-Control-Allow-Origin', '*')
            ->withHeader('Cache-Control', 'public, max-age=' . self::LIFETIME);
    }

    /**
     * Built at most once per lifetime and kept in the "hash" cache, tagged with
     * the root page and every listed page: editing one of them (or adding a
     * page below it) flushes the manifest, like the page cache. Changes the
     * tags cannot see, such as start or end times passing, appear after the
     * lifetime.
     *
     * @return array<string, mixed>
     */
    private function manifest(Site $site, Publisher $publisher, ServerRequestInterface $request): array
    {
        $cache = $this->cacheManager->getCache('hash');
        $origin = $this->urlResolver->origin($site, $request);
        $identifier = 'provenance_reginald_' . sha1($site->getIdentifier() . '|' . $origin . '|' . serialize($publisher));
        $manifest = $cache->get($identifier);
        if (is_array($manifest)) {
            return $manifest;
        }

        $now = $this->context->getPropertyFromAspect('date', 'full');
        $cogs = $this->cogCollector->collect($site, $request, $now->getTimestamp());
        $manifest = $this->manifestBuilder->build(
            $publisher,
            $cogs,
            \DateTimeImmutable::createFromInterface($now)->setTimezone(new \DateTimeZone('UTC')),
            $origin . WellKnownRouter::BASE_PATH
        );
        $tags = array_map(static fn(Cog $cog): string => 'pageId_' . $cog->pageUid, $cogs);
        $tags[] = 'pageId_' . $site->getRootPageId();
        $cache->set($identifier, $manifest, array_values(array_unique($tags)), self::LIFETIME);

        return $manifest;
    }
}
