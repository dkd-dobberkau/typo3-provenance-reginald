<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Tests\Functional\Command;

use CmsProvenance\ProvenanceReginald\Command\RegisterCommand;
use CmsProvenance\ProvenanceReginald\Command\StatusCommand;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class RegisterCommandTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['seo'];

    protected array $testExtensionsToLoad = [
        'cms-provenance/provenance',
        'cms-provenance/provenance-reginald',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        putenv('REGINALD_API_TOKEN');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Pages.csv');
        $siteWriter = $this->get(SiteWriter::class);
        $siteWriter->createNewBasicSite('main', 1, 'https://example.org/', ['cms-provenance/provenance-reginald']);
    }

    #[Test]
    public function registerWithoutTokenFails(): void
    {
        $tester = new CommandTester($this->get(RegisterCommand::class));

        self::assertSame(1, $tester->execute(['site' => 'main']));
        self::assertStringContainsString('REGINALD_API_TOKEN', $tester->getDisplay());
    }

    #[Test]
    public function statusWithoutTokenFails(): void
    {
        $tester = new CommandTester($this->get(StatusCommand::class));

        self::assertSame(1, $tester->execute([]));
        self::assertStringContainsString('REGINALD_API_TOKEN', $tester->getDisplay());
    }

    #[Test]
    public function registerWithoutNamespaceFails(): void
    {
        putenv('REGINALD_API_TOKEN=reg_test');
        $tester = new CommandTester($this->get(RegisterCommand::class));

        self::assertSame(1, $tester->execute(['site' => 'main']));
        self::assertStringContainsString('provenance.reginald.namespace', $tester->getDisplay());
        self::assertStringNotContainsString('reg_test', $tester->getDisplay());
        putenv('REGINALD_API_TOKEN');
    }

    #[Test]
    public function registerWithUnknownSiteFails(): void
    {
        putenv('REGINALD_API_TOKEN=reg_test');
        $tester = new CommandTester($this->get(RegisterCommand::class));

        self::assertSame(1, $tester->execute(['site' => 'nope']));
        self::assertStringContainsString('nope', $tester->getDisplay());
        putenv('REGINALD_API_TOKEN');
    }
}
