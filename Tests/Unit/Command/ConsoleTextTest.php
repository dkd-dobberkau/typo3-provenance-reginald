<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Tests\Unit\Command;

use CmsProvenance\ProvenanceReginald\Command\ConsoleText;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Formatter\OutputFormatter;

final class ConsoleTextTest extends TestCase
{
    #[Test]
    public function removesControlCharacters(): void
    {
        // ESC sequences (OSC 52 writes to the clipboard), BEL, DEL and C1 controls
        self::assertSame(']52;c;aGk=https://x', ConsoleText::safe("\e]52;c;aGk=\x07https://x"));
        self::assertSame('ab', ConsoleText::safe("a\x7Fb"));
        self::assertSame('ab', ConsoleText::safe("a\u{9B}b"));
        self::assertSame('Über', ConsoleText::safe('Über'));
    }

    #[Test]
    public function formatterTagsStayLiteral(): void
    {
        $formatter = new OutputFormatter(true);

        self::assertSame('<href=https://evil.test>Listing</>', $formatter->format(ConsoleText::safe('<href=https://evil.test>Listing</>')));
        self::assertSame('<fg=red>x</>', $formatter->format(ConsoleText::safe('<fg=red>x</>')));
    }

    #[Test]
    public function withoutControlsKeepsTagsForSelfEscapingBlocks(): void
    {
        self::assertSame('<fg=red>x</>', ConsoleText::withoutControls("<fg=red>\ex</>"));
    }

    #[Test]
    public function invalidUtf8IsStillCleaned(): void
    {
        self::assertSame("a\xFFb", ConsoleText::safe("a\xFF\eb"));
    }
}
