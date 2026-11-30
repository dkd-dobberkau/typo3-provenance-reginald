<?php

declare(strict_types=1);

namespace CmsProvenance\ProvenanceReginald\Command;

use CmsProvenance\ProvenanceReginald\Http\ManifestMiddleware;
use CmsProvenance\ProvenanceReginald\Manifest\PublisherSettings;
use CmsProvenance\ProvenanceReginald\Registry\ReginaldClient;
use CmsProvenance\ProvenanceReginald\Registry\RegistryError;
use GuzzleHttp\Exception\GuzzleException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Exception\SiteNotFoundException;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Site\SiteFinder;

#[AsCommand(
    name: 'provenance:reginald:register',
    description: 'Register a site with the REGINALD registry, which then crawls its /.well-known/mx-cogs.json.'
)]
final class RegisterCommand extends Command
{
    public function __construct(
        private readonly SiteFinder $siteFinder,
        private readonly PublisherSettings $publisherSettings,
        private readonly ReginaldClient $client,
        private readonly RequestFactory $requestFactory,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('site', InputArgument::REQUIRED, 'Site identifier');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $token = ApiToken::fromEnvironment();
        if ($token === '') {
            $io->error('Set ' . ApiToken::VARIABLE . ' to your registry API token.');
            return Command::FAILURE;
        }

        $identifier = (string)$input->getArgument('site');
        try {
            $site = $this->siteFinder->getSiteByIdentifier($identifier);
        } catch (SiteNotFoundException) {
            $io->error('No site "' . $identifier . '".');
            return Command::FAILURE;
        }

        $base = $site->getBase();
        if ($base->getHost() === '') {
            $io->error('Site "' . $identifier . '" needs an absolute base URL to be registered.');
            return Command::FAILURE;
        }
        $publisher = $this->publisherSettings->fromSite($site, new ServerRequest($base));
        if ($publisher === null) {
            $io->error('Set a valid provenance.reginald.namespace for site "' . $identifier . '".');
            return Command::FAILURE;
        }

        $manifestUrl = (string)$base->withPath(ManifestMiddleware::PATH)->withQuery('')->withFragment('');
        if (!$this->isReachable($manifestUrl)) {
            $io->error('The manifest is not reachable at ' . $manifestUrl . '. The registry could not crawl it.');
            return Command::FAILURE;
        }

        try {
            $answer = $this->client->register($publisher, $manifestUrl, $token);
        } catch (RegistryError $error) {
            $io->error(ConsoleText::withoutControls($error->getMessage()));
            return Command::FAILURE;
        }

        $io->success('Registered namespace "' . $publisher->namespace . '" with manifest ' . $manifestUrl . '.');
        if (is_string($answer['listing_url'] ?? null)) {
            $io->writeln('Listing: ' . ConsoleText::safe($answer['listing_url']));
        }

        return Command::SUCCESS;
    }

    private function isReachable(string $url): bool
    {
        try {
            return $this->requestFactory->request($url, 'GET', ['http_errors' => false, 'timeout' => 10])->getStatusCode() === 200;
        } catch (GuzzleException) {
            return false;
        }
    }
}
