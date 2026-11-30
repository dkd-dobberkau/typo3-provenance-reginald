<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Tests\Unit\Manifest;

use CmsProvenance\ProvenanceReginald\Manifest\CogName;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CogNameTest extends TestCase
{
    #[Test]
    public function fromSlugFlattensPath(): void
    {
        self::assertSame('about-team', CogName::fromSlug('/about/team'));
        self::assertSame('home', CogName::fromSlug('/'));
        self::assertSame('home', CogName::fromSlug(''));
        self::assertSame('ber-uns', CogName::fromSlug('/Über uns'));
        self::assertSame('a-b', CogName::fromSlug('//A--b//'));
    }

    #[Test]
    public function uniqueAppendsCounterToRepeats(): void
    {
        self::assertSame(['a-b-c', 'a-b-c-2', 'x'], CogName::unique(['a-b-c', 'a-b-c', 'x']));
        self::assertSame(['a', 'a-2', 'a-3'], CogName::unique(['a', 'a', 'a']));
    }

    #[Test]
    public function uniqueAvoidsNamesThatAlreadyExist(): void
    {
        // "a-2" is a real slug, so the second "a" must not take it.
        self::assertSame(['a', 'a-2', 'a-3'], CogName::unique(['a', 'a-2', 'a']));
    }
}
