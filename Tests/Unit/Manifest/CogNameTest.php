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
    public function uniqueSuffixesRepeatsWithTheirPageUid(): void
    {
        self::assertSame([7 => 'a-b-c', 8 => 'a-b-c-8', 9 => 'x'], CogName::unique([7 => 'a-b-c', 8 => 'a-b-c', 9 => 'x']));
        self::assertSame([3 => 'a', 5 => 'a-5', 6 => 'a-6'], CogName::unique([3 => 'a', 5 => 'a', 6 => 'a']));
    }

    #[Test]
    public function nameOfAPageDoesNotDependOnOtherRepeats(): void
    {
        // Page 8 keeps its name whether or not page 6 collides as well.
        self::assertSame('a-8', CogName::unique([3 => 'a', 8 => 'a'])[8]);
        self::assertSame('a-8', CogName::unique([3 => 'a', 6 => 'a', 8 => 'a'])[8]);
    }

    #[Test]
    public function uniqueAvoidsNamesThatAlreadyExist(): void
    {
        // "a-5" is a real slug of page 6, so page 5 must not take it.
        self::assertSame([3 => 'a', 5 => 'a-5-5', 6 => 'a-5'], CogName::unique([3 => 'a', 5 => 'a', 6 => 'a-5']));
    }
}
