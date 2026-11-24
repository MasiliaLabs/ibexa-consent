<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Policy;

use Doctrine\ORM\EntityManagerInterface;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Language\LanguageCodes;
use Masilia\IbexaConsent\Persistence\Entity\CategoryRecord;
use Masilia\IbexaConsent\Persistence\Entity\CookieRecord;
use Masilia\IbexaConsent\Persistence\Entity\PolicyRecord;
use Masilia\IbexaConsent\Persistence\Entity\ServiceRecord;
use Masilia\IbexaConsent\Persistence\Entity\TranslationRecord;
use Masilia\IbexaConsent\Persistence\PolicyStore;

/** Reads a site's policy as one document for the admin page, and writes it back (the whole document, in one transaction). */
final class PolicyEditor
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PolicyStore $store,
        private readonly ConsentGate $gate,
    ) {
    }

    /** @return array<string, mixed> */
    public function read(Site $site): array
    {
        $policy = $this->store->policy($site->identifier);
        $texts = $policy === null ? [] : $this->store->translations('policy', $site->identifier);

        $languages = [];
        foreach ($site->siteaccesses as $siteaccess) {
            foreach ($siteaccess->languages as $code) {
                $languages[LanguageCodes::toIso($code)] = true;
            }
        }
        foreach (array_keys($texts) as $iso) {
            $languages[$iso] = true;
        }

        return [
            'site' => ['identifier' => $site->identifier, 'name' => $site->name],
            'languages' => array_keys($languages),
            'exists' => $policy !== null,
            'policy' => $policy === null ? null : [
                'version' => $policy->version,
                'status' => $policy->status,
                'retentionDays' => $policy->retentionDays,
                'cookieName' => $policy->cookieName,
                'style' => $policy->style + ['position' => 'bottom', 'layout' => 'card', 'theme' => 'light', 'accent' => ''],
            ],
            'texts' => $texts,
            'categories' => array_map(fn (CategoryRecord $c): array => [
                'identifier' => $c->identifier,
                'required' => $c->required,
                'defaultEnabled' => $c->defaultEnabled,
                'texts' => $this->store->translations('category', (string) $c->id),
            ], $policy === null ? [] : $this->store->categories($site->identifier)),
            'services' => array_map(static fn (ServiceRecord $s): array => [
                'provider' => $s->provider, 'category' => $s->categoryIdentifier, 'settings' => $s->settings, 'enabled' => $s->enabled,
            ], $policy === null ? [] : $this->allServices($site->identifier)),
            'cookies' => array_map(fn (CookieRecord $c): array => [
                'pattern' => $c->pattern, 'category' => $c->categoryIdentifier, 'provider' => $c->provider, 'lifetime' => $c->lifetime,
                'texts' => $this->store->translations('cookie', (string) $c->id),
            ], $policy === null ? [] : $this->store->cookies($site->identifier)),
            'catalogue' => array_map(static fn ($d): array => [
                'identifier' => $d->identifier, 'label' => $d->label, 'category' => $d->category, 'cookies' => $d->cookies, 'requiredSettings' => $d->requiredSettings,
            ], $this->gate->catalogue()),
        ];
    }

    /** Saves the document of a policy that exists. The body must have been validated. @param array<string, mixed> $body */
    public function save(Site $site, array $body): void
    {
        $id = $site->identifier;
        $policy = $this->em->find(PolicyRecord::class, $id) ?? throw new \LogicException('No policy: create it first.');

        $this->em->wrapInTransaction(function () use ($id, $body, $policy): void {
            $policy->retentionDays = (int) $body['policy']['retentionDays'];
            $policy->cookieName = (string) $body['policy']['cookieName'];
            $style = [
                'position' => $body['policy']['style']['position'] ?? 'bottom',
                'layout' => $body['policy']['style']['layout'] ?? 'card',
                'theme' => $body['policy']['style']['theme'] ?? 'light',
            ];
            if (($body['policy']['style']['accent'] ?? '') !== '') {
                $style['accent'] = $body['policy']['style']['accent'];
            }
            $policy->style = $style;
            $policy->updatedAt = new \DateTimeImmutable();

            $this->clear($id, ['category' => CategoryRecord::class, 'cookie' => CookieRecord::class], [ServiceRecord::class]);
            $this->replaceTexts('policy', $id, $body['texts']);

            foreach (array_values($body['categories']) as $position => $category) {
                $record = new CategoryRecord($id, $category['identifier'], $category['required'] === true, $category['required'] === true || ($category['defaultEnabled'] ?? false) === true, $position);
                $this->em->persist($record);
                $this->em->flush();
                $this->replaceTexts('category', (string) $record->id, $category['texts'] ?? []);
            }
            foreach ($body['services'] ?? [] as $service) {
                $this->em->persist(new ServiceRecord($id, $service['provider'], $service['category'], array_map('strval', $service['settings'] ?? []), ($service['enabled'] ?? true) === true));
            }
            foreach ($body['cookies'] ?? [] as $cookie) {
                $record = new CookieRecord($id, $cookie['pattern'], $cookie['category'], $cookie['provider'] ?? null, $cookie['lifetime'] ?? null);
                $this->em->persist($record);
                $this->em->flush();
                $this->replaceTexts('cookie', (string) $record->id, $cookie['texts'] ?? []);
            }
            $this->em->flush();
        });
    }

    /** First publication keeps version 1; a later one raises the version, so every visitor is asked again. */
    public function publish(Site $site): PolicyRecord
    {
        $policy = $this->em->find(PolicyRecord::class, $site->identifier) ?? throw new \LogicException('No policy: create it first.');
        if ($policy->status === 'published') {
            ++$policy->version;
        }
        $policy->status = 'published';
        $policy->updatedAt = new \DateTimeImmutable();
        $this->em->flush();

        return $policy;
    }

    /** @return list<ServiceRecord> the disabled ones too: the editor sees what he switched off */
    private function allServices(string $site): array
    {
        return $this->em->getRepository(ServiceRecord::class)->findBy(['siteIdentifier' => $site], ['id' => 'ASC']);
    }

    /**
     * Removes the categories and cookies of a site with their translations, and the services.
     *
     * @param array<string, class-string> $withTexts kind => entity
     * @param list<class-string>          $plain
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
            $this->em->persist(new TranslationRecord($kind, $ownerId, (string) $language, array_map('strval', $texts)));
        }
    }
}
