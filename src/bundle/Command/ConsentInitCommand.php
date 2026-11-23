<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Command;

use Doctrine\ORM\EntityManagerInterface;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\IbexaConsent\Defaults\DefaultPolicy;
use Masilia\IbexaConsent\Persistence\Entity\CategoryRecord;
use Masilia\IbexaConsent\Persistence\Entity\PolicyRecord;
use Masilia\IbexaConsent\Persistence\Entity\TranslationRecord;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'masilia:consent:init', description: 'Create the default consent policy (4 categories, texts in en/fr/ar) of a site of the registry, as a draft')]
final class ConsentInitCommand extends Command
{
    public function __construct(private readonly SiteRegistry $sites, private readonly EntityManagerInterface $em)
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
        if ($this->sites->find($identifier) === null) {
            $io->error(sprintf('There is no site "%s" in the registry.', $identifier));

            return Command::FAILURE;
        }
        if ($this->em->find(PolicyRecord::class, $identifier) !== null) {
            $io->note(sprintf('The site "%s" already has a policy: nothing changed.', $identifier));

            return Command::SUCCESS;
        }

        $this->em->persist(new PolicyRecord($identifier));
        foreach (DefaultPolicy::policyTexts() as $language => $texts) {
            $this->em->persist(new TranslationRecord('policy', $identifier, $language, $texts));
        }
        $this->em->flush();

        foreach (DefaultPolicy::CATEGORIES as $position => $definition) {
            $category = new CategoryRecord($identifier, $definition['identifier'], $definition['required'], $definition['defaultEnabled'], $position);
            $this->em->persist($category);
            $this->em->flush(); // the id of the category owns its translations
            foreach (DefaultPolicy::categoryTexts()[$definition['identifier']] as $language => $texts) {
                $this->em->persist(new TranslationRecord('category', (string) $category->id, $language, $texts));
            }
        }
        $this->em->flush();

        $io->success(sprintf('Policy of "%s" created as a draft, with 4 categories.', $identifier));

        return Command::SUCCESS;
    }
}
