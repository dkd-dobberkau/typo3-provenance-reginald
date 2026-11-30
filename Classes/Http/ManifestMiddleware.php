<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Http;

use CmsProvenance\Provenance\Service\AbsoluteUrlResolver;
use CmsProvenance\Provenance\WellKnown\WellKnownRouter;
use CmsProvenance\ProvenanceReginald\Manifest\CogCollector;
use CmsProvenance\ProvenanceReginald\Manifest\ManifestBuilder;
use CmsProvenance\ProvenanceReginald\Manifest\PublisherSettings;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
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

    public function __construct(
        private PublisherSettings $publisherSettings,
        private CogCollector $cogCollector,
        private ManifestBuilder $manifestBuilder,
        private AbsoluteUrlResolver $urlResolver,
        private Context $context,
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

        $now = $this->context->getPropertyFromAspect('date', 'full');
        $manifest = $this->manifestBuilder->build(
            $publisher,
            $this->cogCollector->collect($site, $request, $now->getTimestamp()),
            \DateTimeImmutable::createFromInterface($now)->setTimezone(new \DateTimeZone('UTC')),
            $this->urlResolver->origin($site, $request) . WellKnownRouter::BASE_PATH
        );

        return (new JsonResponse($manifest, 200, [], self::JSON_FLAGS))
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withHeader('Access-Control-Allow-Origin', '*')
            ->withHeader('Cache-Control', 'public, max-age=3600');
    }
}
