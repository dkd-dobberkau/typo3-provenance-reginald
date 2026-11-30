<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Manifest;

use TYPO3\CMS\Core\Site\Entity\Site;

/**
 * The publisher of a site, from its settings. A site without a valid
 * namespace, or whose base names no host, has no manifest: with a base such
 * as "/", the request's Host header would decide the publisher's domain and
 * every URL in the manifest.
 */
final class PublisherSettings
{
    public function fromSite(Site $site): ?Publisher
    {
        $domain = $site->getBase()->getHost();
        if ($domain === '') {
            return null;
        }
        $settings = $site->getSettings();
        $namespace = trim((string)$settings->get('provenance.reginald.namespace', ''));
        if (preg_match(ManifestBuilder::NAMESPACE_PATTERN, $namespace) !== 1) {
            return null;
        }

        return new Publisher(
            $namespace,
            trim((string)$settings->get('provenance.reginald.publisherName', '')) ?: $site->getIdentifier(),
            $domain,
            trim((string)$settings->get('provenance.reginald.contact', '')),
        );
    }
}
