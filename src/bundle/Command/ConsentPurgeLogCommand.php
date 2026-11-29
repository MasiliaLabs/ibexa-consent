<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Command;

use DateTimeImmutable;
use Masilia\IbexaConsent\Persistence\LogStore;
use Masilia\IbexaConsent\Settings\Settings;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/** @internal */
#[AsCommand(name: 'masilia:consent:purge-log', description: 'Remove the entries of the consent log older than the retention (masilia_ibexa_consent.log.retention_days). The daily counts are kept.')]
final class ConsentPurgeLogCommand extends Command
{
    public function __construct(private readonly LogStore $log, private readonly Settings $settings)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('days', null, InputOption::VALUE_REQUIRED, 'Keep this many days instead of the configured retention');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $days = $input->getOption('days') !== null ? (int) $input->getOption('days') : $this->settings->logRetentionDays;
        if ($days < 1) {
            $io->error('The number of days to keep is at least 1.');

            return Command::FAILURE;
        }

        $removed = $this->log->purgeOlderThan(new DateTimeImmutable(sprintf('-%d days', $days)));
        $io->success(sprintf('%d entr%s older than %d days removed.', $removed, $removed === 1 ? 'y' : 'ies', $days));

        return Command::SUCCESS;
    }
}
