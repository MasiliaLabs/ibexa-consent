<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Command;

use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\IbexaConsent\Policy\PolicyPorter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/** @internal */
#[AsCommand(name: 'masilia:consent:export', description: 'Export the working copy of the consent policy of a site as JSON (to a file, or to the output)')]
final class ConsentExportCommand extends Command
{
    public function __construct(private readonly SiteRegistry $sites, private readonly PolicyPorter $porter)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('site', InputArgument::REQUIRED, 'The identifier of the site in the registry')
            ->addArgument('file', InputArgument::OPTIONAL, 'Where to write it; the output when omitted');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $site = $this->sites->find((string) $input->getArgument('site'));
        if ($site === null) {
            $io->error('There is no such site in the registry.');

            return Command::FAILURE;
        }
        $payload = $this->porter->export($site);
        if ($payload === null) {
            $io->error('This site has no policy to export.');

            return Command::FAILURE;
        }

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
        $file = $input->getArgument('file');
        if (is_string($file)) {
            file_put_contents($file, $json);
            $io->success(sprintf('The policy of "%s" is in %s.', $site->identifier, $file));

            return Command::SUCCESS;
        }
        $output->write($json);

        return Command::SUCCESS;
    }
}
