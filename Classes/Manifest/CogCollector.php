<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Manifest;

use CmsProvenance\Provenance\Domain\Repository\ProvenanceRecordRepository;
use CmsProvenance\Provenance\Domain\Repository\PublicPageRepository;
use CmsProvenance\Provenance\Service\AbsoluteUrlResolver;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\Entity\Site;

/**
 * The pages of a site that go into the manifest: public standard pages in the
 * default language, as the core extension defines them, that carry a visible
 * provenance record. Pages without a record have nothing to point at.
 */
final readonly class CogCollector
{
    public function __construct(
        private PublicPageRepository $publicPageRepository,
        private ProvenanceRecordRepository $recordRepository,
        private AbsoluteUrlResolver $urlResolver,
        private ConnectionPool $connectionPool,
    ) {}

    /**
     * @return list<Cog> sorted by page uid
     */
    public function collect(Site $site, ServerRequestInterface $request, int $now): array
    {
        $pageUids = $this->publicPageRepository->publicPageUids($site->getRootPageId(), $now);
        $pages = $this->pageRows($pageUids);

        $found = [];
        foreach ($pageUids as $pageUid) {
            $record = $this->recordRepository->findByPage($pageUid);
            if ($record === null || !isset($pages[$pageUid])) {
                continue;
            }
            $page = $pages[$pageUid];
            $found[] = [
                'name' => CogName::fromSlug((string)$page['slug']),
                'description' => trim((string)$page['abstract']) ?: trim((string)$page['description']),
                'url' => $this->urlResolver->pageUrl($site, $pageUid, $request),
                'tags' => $this->tags((string)$page['keywords']),
                'modified' => $this->date($record->lastSubstantiveRevisionAt ?? $record->firstPublishedAt),
                'documentUri' => $record->documentUri,
            ];
        }

        $names = CogName::unique(array_column($found, 'name'));

        return array_map(
            static fn(array $cog, string $name): Cog => new Cog($name, $cog['description'], $cog['url'], $cog['tags'], $cog['modified'], $cog['documentUri']),
            $found,
            $names
        );
    }

    /**
     * @param list<int> $pageUids
     * @return array<int, array<string, mixed>> by uid
     */
    private function pageRows(array $pageUids): array
    {
        if ($pageUids === []) {
            return [];
        }
        $rows = [];
        // Chunked to stay below the parameter limits of SQLite and others.
        foreach (array_chunk($pageUids, 500) as $chunk) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
            $queryBuilder->getRestrictions()->removeAll();
            $result = $queryBuilder
                ->select('uid', 'slug', 'abstract', 'description', 'keywords')
                ->from('pages')
                ->where($queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($chunk, Connection::PARAM_INT_ARRAY)))
                ->executeQuery();
            while ($row = $result->fetchAssociative()) {
                $rows[(int)$row['uid']] = $row;
            }
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    private function tags(string $keywords): array
    {
        $tags = array_filter(array_map('trim', explode(',', $keywords)), static fn(string $tag): bool => $tag !== '');

        return array_values(array_unique($tags));
    }

    private function date(?int $timestamp): ?string
    {
        return $timestamp !== null && $timestamp > 0 ? gmdate('Y-m-d', $timestamp) : null;
    }
}
