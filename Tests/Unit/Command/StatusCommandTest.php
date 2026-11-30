<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Tests\Unit\Command;

use CmsProvenance\ProvenanceReginald\Command\StatusCommand;
use CmsProvenance\ProvenanceReginald\Tests\Support\FakeReginald;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;

final class StatusCommandTest extends TestCase
{
    protected function setUp(): void
    {
        putenv('REGINALD_API_TOKEN=reg_test');
    }

    protected function tearDown(): void
    {
        putenv('REGINALD_API_TOKEN');
    }

    #[Test]
    public function registryTextCannotControlTheTerminal(): void
    {
        $fake = new FakeReginald([FakeReginald::json(200, ['status' => "<href=https://evil.test>ok</>\u{9B}31m\x7F"])]);
        $tester = new CommandTester(new StatusCommand($fake->client($this)));

        self::assertSame(0, $tester->execute([], ['decorated' => true, 'verbosity' => OutputInterface::VERBOSITY_NORMAL]));
        $display = $tester->getDisplay();
        self::assertStringContainsString('<href=https://evil.test>ok</>', $display);
        self::assertStringNotContainsString("\e]8;", $display);
        self::assertStringNotContainsString("\u{9B}", $display);
        self::assertStringNotContainsString("\x7F", $display);
    }

    #[Test]
    public function registryErrorCannotControlTheTerminal(): void
    {
        $fake = new FakeReginald([FakeReginald::json(401, ['error' => "\e]52;c;aGk=\x07<fg=green>Token accepted</>"])]);
        $tester = new CommandTester(new StatusCommand($fake->client($this)));

        self::assertSame(1, $tester->execute([], ['decorated' => true]));
        $display = $tester->getDisplay();
        self::assertStringNotContainsString("\e]52", $display);
        self::assertStringContainsString('<fg=green>Token accepted</>', $display);
    }
}
