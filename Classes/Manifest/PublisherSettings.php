<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Manifest;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Site\Entity\Site;

/**
 * The publisher of a site, from its settings. A site without a valid
 * namespace has no manifest.
 */
final class PublisherSettings
{
    public function fromSite(Site $site, ServerRequestInterface $request): ?Publisher
    {
        $settings = $site->getSettings();
        $namespace = trim((string)$settings->get('provenance.reginald.namespace', ''));
        if (preg_match(ManifestBuilder::NAMESPACE_PATTERN, $namespace) !== 1) {
            return null;
        }

        // A base without host ("/") means the site answers on any host the
        // installation trusts (trustedHostsPattern); then the request's host is the domain.
        $domain = $site->getBase()->getHost() ?: $request->getUri()->getHost();

        return new Publisher(
            $namespace,
            trim((string)$settings->get('provenance.reginald.publisherName', '')) ?: $site->getIdentifier(),
            $domain,
            trim((string)$settings->get('provenance.reginald.contact', '')),
        );
    }
}
