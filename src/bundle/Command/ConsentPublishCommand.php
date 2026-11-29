<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Command;

use LogicException;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\IbexaConsent\Policy\PolicyPublisher;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/** @internal */
#[AsCommand(name: 'masilia:consent:publish', description: 'Publish the working copy of the consent policy of a site (visitors are asked again when it was already published)')]
final class ConsentPublishCommand extends Command
{
    public function __construct(private readonly SiteRegistry $sites, private readonly PolicyPublisher $publisher)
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

        try {
            $problems = $this->publisher->publish($site);
        } catch (LogicException $e) {
            $io->error($e->getMessage().' (masilia:consent:init '.$identifier.')');

            return Command::FAILURE;
        }
        if ($problems !== []) {
            $io->error('The policy is not ready to be published:');
            $io->listing(array_map(static fn (array $p): string => $p['path'].': '.$p['message'], $problems));

            return Command::FAILURE;
        }

        $io->success(sprintf('The policy of "%s" is published.', $identifier));

        return Command::SUCCESS;
    }
}
