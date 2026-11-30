<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Command;

use CmsProvenance\ProvenanceReginald\Registry\ReginaldClient;
use CmsProvenance\ProvenanceReginald\Registry\RegistryError;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'provenance:reginald:status',
    description: 'Show the subscription and listing status of this publisher in the REGINALD registry.'
)]
final class StatusCommand extends Command
{
    public function __construct(
        private readonly ReginaldClient $client,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $token = ApiToken::fromEnvironment();
        if ($token === '') {
            $io->error('Set ' . ApiToken::VARIABLE . ' to your registry API token.');
            return Command::FAILURE;
        }

        try {
            $status = $this->client->status($token);
        } catch (RegistryError $error) {
            $io->error($error->getMessage());
            return Command::FAILURE;
        }
        $output->writeln(json_encode($status, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}');

        return Command::SUCCESS;
    }
}
