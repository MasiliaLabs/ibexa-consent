<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Command;

use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\IbexaConsent\Policy\PolicyPorter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/** @internal */
#[AsCommand(name: 'masilia:consent:import', description: 'Replace the working copy of the consent policy of a site by an exported document (creating the policy when the site has none)')]
final class ConsentImportCommand extends Command
{
    public function __construct(private readonly SiteRegistry $sites, private readonly PolicyPorter $porter)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('file', InputArgument::REQUIRED, 'The exported document')
            ->addOption('site', null, InputOption::VALUE_REQUIRED, 'The site to import into; the site the document was exported from by default')
            ->addOption('publish', null, InputOption::VALUE_NONE, 'Publish it too (visitors are asked again when it was already published)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $file = (string) $input->getArgument('file');
        $payload = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        if (!is_array($payload)) {
            $io->error(sprintf('"%s" is not a readable JSON file.', $file));

            return Command::FAILURE;
        }
        $identifier = (string) ($input->getOption('site') ?? ($payload['site'] ?? ''));
        $site = $this->sites->find($identifier);
        if ($site === null) {
            $io->error(sprintf('There is no site "%s" in the registry: give one with --site.', $identifier));

            return Command::FAILURE;
        }

        $problems = $this->porter->import($site, $payload, $input->getOption('publish') === true);
        if ($problems !== []) {
            $io->error('The document cannot be used as it is:');
            $io->listing(array_map(static fn (array $p): string => $p['path'].': '.$p['message'], $problems));

            return Command::FAILURE;
        }

        $io->success(sprintf('The policy of "%s" was replaced%s.', $site->identifier, $input->getOption('publish') === true ? ' and published' : ' (not published yet)'));
        $identifiers = PolicyPorter::identifiersToCheck($payload);
        if ($identifiers !== []) {
            $io->warning('These settings come from the file, and may be those of the environment it was written in (the id of a measure, for one). Check them'.($input->getOption('publish') === true ? ':' : ' before you publish:'));
            $io->listing($identifiers);
        }

        return Command::SUCCESS;
    }
}
