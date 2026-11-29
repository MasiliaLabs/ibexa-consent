<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Command;

use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\IbexaConsent\Language\SiteLanguages;
use Masilia\IbexaConsent\Policy\PolicyInitializer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/** @internal */
#[AsCommand(name: 'masilia:consent:init', description: 'Create the default consent policy (4 categories, texts in en/fr/ar) of a site of the registry, as a draft')]
final class ConsentInitCommand extends Command
{
    public function __construct(private readonly SiteRegistry $sites, private readonly PolicyInitializer $initializer)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('site', InputArgument::REQUIRED, 'The identifier of the site in the registry');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $identifier = (string) $input->getArgument('site');
        $site = $this->sites->find($identifier);
        if ($site === null) {
            $io->error(sprintf('There is no site "%s" in the registry.', $identifier));

            return Command::FAILURE;
        }
        if (!$this->initializer->initialize($identifier, SiteLanguages::of($site))) {
            $io->note(sprintf('The site "%s" already has a policy: nothing changed.', $identifier));

            return Command::SUCCESS;
        }

        $io->success(sprintf('Policy of "%s" created as a draft, with 4 categories, texts in %s.', $identifier, implode(', ', SiteLanguages::of($site))));

        return Command::SUCCESS;
    }
}
