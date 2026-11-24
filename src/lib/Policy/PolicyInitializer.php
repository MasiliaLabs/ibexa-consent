<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Policy;

use Doctrine\ORM\EntityManagerInterface;
use Masilia\IbexaConsent\Defaults\DefaultPolicy;
use Masilia\IbexaConsent\Persistence\Entity\CategoryRecord;
use Masilia\IbexaConsent\Persistence\Entity\PolicyRecord;
use Masilia\IbexaConsent\Persistence\Entity\TranslationRecord;

/** The policy a site starts with: draft, four categories, texts in English, French and Arabic. */
final class PolicyInitializer
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /**
     * @param list<string> $languages the languages of the site (ISO): the texts are created for these only
     *
     * @return bool false when the site already has a policy (nothing is changed)
     */
    public function initialize(string $site, array $languages = ['en']): bool
    {
        if ($this->em->find(PolicyRecord::class, $site) !== null) {
            return false;
        }

        $this->em->wrapInTransaction(function () use ($site, $languages): void {
            $this->em->persist(new PolicyRecord($site));
            foreach (DefaultPolicy::policyTextsFor($languages) as $language => $texts) {
                $this->em->persist(new TranslationRecord('policy', $site, $language, $texts));
            }
            foreach (DefaultPolicy::CATEGORIES as $position => $definition) {
                $category = new CategoryRecord($site, $definition['identifier'], $definition['required'], $definition['defaultEnabled'], $position);
                $this->em->persist($category);
                $this->em->flush(); // the id of the category owns its translations
                foreach (DefaultPolicy::categoryTextsFor($languages)[$definition['identifier']] as $language => $texts) {
                    $this->em->persist(new TranslationRecord('category', (string) $category->id, $language, $texts));
                }
            }
            $this->em->flush();
        });

        return true;
    }
}
