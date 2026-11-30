<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Tests\Functional\Http;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Http\MiddlewareStackResolver;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * The manifest is shared through a cache, so it must be built before any
 * backend or frontend user, and the preview simulation that depends on them,
 * can change what the request sees.
 */
final class MiddlewareOrderTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'cms-provenance/provenance',
        'cms-provenance/provenance-reginald',
    ];

    #[Test]
    public function manifestRunsBeforeAuthenticationAndPreview(): void
    {
        $order = array_keys($this->get(MiddlewareStackResolver::class)->resolve('frontend')->getArrayCopy());
        $position = array_flip($order);
        $manifest = $position['cms-provenance/reginald-manifest'];
        // Orientation-independent: "runs before X" means X lies on the same side as the page resolver.
        $direction = $position['typo3/cms-frontend/page-resolver'] <=> $manifest;

        foreach (['typo3/cms-frontend/backend-user-authentication', 'typo3/cms-frontend/authentication', 'typo3/cms-frontend/preview-simulator'] as $later) {
            self::assertSame($direction, $position[$later] <=> $manifest, $later);
        }
        self::assertSame(-$direction, $position['typo3/cms-frontend/site'] <=> $manifest);
    }
}
