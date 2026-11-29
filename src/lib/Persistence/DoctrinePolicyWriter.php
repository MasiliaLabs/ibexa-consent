<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence;

use Closure;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Masilia\IbexaConsent\Persistence\Entity\CategoryRecord;
use Masilia\IbexaConsent\Persistence\Entity\CookieRecord;
use Masilia\IbexaConsent\Persistence\Entity\LogRecord;
use Masilia\IbexaConsent\Persistence\Entity\PolicyRecord;
use Masilia\IbexaConsent\Persistence\Entity\ServiceRecord;
use Masilia\IbexaConsent\Persistence\Entity\SnapshotRecord;
use Masilia\IbexaConsent\Persistence\Entity\StatRecord;
use Masilia\IbexaConsent\Persistence\Entity\TranslationRecord;

/** @internal */
final readonly class DoctrinePolicyWriter implements PolicyWriter
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function create(PolicyRecord $policy, array $texts, array $categories): void
    {
        $this->em->wrapInTransaction(function () use ($policy, $texts, $categories): void {
            $this->em->persist($policy);
            $this->replaceTexts('policy', $policy->siteIdentifier, $texts);
            foreach ($categories as $position => $category) {
                $record = new CategoryRecord($policy->siteIdentifier, $category['identifier'], $category['required'], $category['defaultEnabled'], $position);
                $this->em->persist($record);
                $this->em->flush(); // the id of the category owns its translations
                $this->replaceTexts('category', (string) $record->id, $category['texts']);
            }
            $this->em->flush();
        });
    }

    public function save(string $site, array $body): void
    {
        $policy = $this->em->find(PolicyRecord::class, $site) ?? throw new LogicException('No policy: create it first.');

        $this->em->wrapInTransaction(function () use ($site, $body, $policy): void {
            $policy->retentionDays = (int) $body['policy']['retentionDays'];
            $policy->cookieName = (string) $body['policy']['cookieName'];
            $style = [
                'position' => $body['policy']['style']['position'] ?? 'bottom',
                'layout' => $body['policy']['style']['layout'] ?? 'card',
                'theme' => $body['policy']['style']['theme'] ?? 'light',
                'emphasis' => $body['policy']['style']['emphasis'] ?? 'equal',
                'reopen' => $body['policy']['style']['reopen'] ?? 'floating',
            ];
            if (($body['policy']['style']['accent'] ?? '') !== '') {
                $style['accent'] = $body['policy']['style']['accent'];
            }
            $policy->style = $style;
            $policy->updatedAt = new DateTimeImmutable();

            $this->clear($site, ['category' => CategoryRecord::class, 'cookie' => CookieRecord::class], [ServiceRecord::class]);
            $this->replaceTexts('policy', $site, $body['texts']);

            foreach (array_values($body['categories']) as $position => $category) {
                $record = new CategoryRecord($site, $category['identifier'], $category['required'] === true, $category['required'] === true || ($category['defaultEnabled'] ?? false) === true, $position);
                $this->em->persist($record);
                $this->em->flush();
                $this->replaceTexts('category', (string) $record->id, $category['texts'] ?? []);
            }
            foreach ($body['services'] ?? [] as $service) {
                $this->em->persist(new ServiceRecord($site, $service['provider'], $service['category'], array_map(strval(...), $service['settings'] ?? []), ($service['enabled'] ?? true) === true, (string) ($service['instance'] ?? '')));
            }
            foreach ($body['cookies'] ?? [] as $cookie) {
                $record = new CookieRecord($site, $cookie['pattern'], $cookie['category'], $cookie['provider'] ?? null, $cookie['lifetime'] ?? null);
                $this->em->persist($record);
                $this->em->flush();
                $this->replaceTexts('cookie', (string) $record->id, $cookie['texts'] ?? []);
            }
            $this->em->flush();
        });
    }

    public function publish(string $site, Closure $snapshot): PolicyRecord
    {
        $policy = $this->em->find(PolicyRecord::class, $site) ?? throw new LogicException('No policy: create it first.');

        $this->em->wrapInTransaction(function () use ($policy, $snapshot): void {
            if ($policy->status === 'published') {
                ++$policy->version;
            }
            $policy->status = 'published';
            $policy->updatedAt = new DateTimeImmutable();
            $this->em->persist($snapshot($policy->version));
            $this->em->flush();
        });

        return $policy;
    }

    public function delete(string $site): void
    {
        $this->em->wrapInTransaction(function () use ($site): void {
            $this->clear($site, ['category' => CategoryRecord::class, 'cookie' => CookieRecord::class], [ServiceRecord::class]);
            foreach ($this->em->getRepository(TranslationRecord::class)->findBy(['ownerKind' => 'policy', 'ownerId' => $site]) as $text) {
                $this->em->remove($text);
            }
            if (($policy = $this->em->find(PolicyRecord::class, $site)) !== null) {
                $this->em->remove($policy);
            }
            $this->em->flush();
            // Rows that are removed without being read (the counts carry a date in their identifier, which the ORM cannot hydrate).
            foreach ([SnapshotRecord::class, StatRecord::class, LogRecord::class] as $class) {
                $this->em->createQuery(sprintf('DELETE FROM %s r WHERE r.siteIdentifier = :site', $class))->setParameter('site', $site)->execute();
            }
        });
    }

    /**
     * Removes the categories and cookies of a site with their translations, and the services.
     *
     * @param array<string, class-string<CategoryRecord|CookieRecord>> $withTexts kind => entity
     * @param list<class-string>                                       $plain
     */
    private function clear(string $site, array $withTexts, array $plain): void
    {
        foreach ($withTexts as $kind => $class) {
            foreach ($this->em->getRepository($class)->findBy(['siteIdentifier' => $site]) as $record) {
                foreach ($this->em->getRepository(TranslationRecord::class)->findBy(['ownerKind' => $kind, 'ownerId' => (string) $record->id]) as $text) {
                    $this->em->remove($text);
                }
                $this->em->remove($record);
            }
        }
        foreach ($plain as $class) {
            foreach ($this->em->getRepository($class)->findBy(['siteIdentifier' => $site]) as $record) {
                $this->em->remove($record);
            }
        }
        $this->em->flush();
    }

    /** @param array<string, array<string, string>> $byLanguage */
    private function replaceTexts(string $kind, string $ownerId, array $byLanguage): void
    {
        foreach ($this->em->getRepository(TranslationRecord::class)->findBy(['ownerKind' => $kind, 'ownerId' => $ownerId]) as $old) {
            $this->em->remove($old);
        }
        $this->em->flush();
        foreach ($byLanguage as $language => $texts) {
            $this->em->persist(new TranslationRecord($kind, $ownerId, $language, array_map(strval(...), $texts)));
        }
    }
}
