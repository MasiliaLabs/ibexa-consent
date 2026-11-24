<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteAccessDefinition;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\IbexaConsent\Defaults\DefaultPolicy;
use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Language\SiteLanguages;
use Masilia\IbexaConsent\Persistence\Entity\PolicyRecord;
use Masilia\IbexaConsent\Persistence\PolicyStore;
use Masilia\IbexaConsent\Policy\PolicyEditor;
use PHPUnit\Framework\TestCase;

final class SiteLanguagesTest extends TestCase
{
    /** @param array<string, list<string>> $siteaccesses name => languages */
    private function site(array $siteaccesses): Site
    {
        $definitions = [];
        foreach ($siteaccesses as $name => $languages) {
            $definitions[] = new SiteAccessDefinition($name, $languages, $name . '.test');
        }

        return new Site('group', 'Group', SiteStatus::Active, 2, 'standard', $definitions);
    }

    public function testTheLanguagesAreThoseOfTheSiteaccessesWithoutDuplicates(): void
    {
        $fuelexit = $this->site(['fossil_exit' => ['eng-GB'], 'fossil_exit_fr' => ['fre-FR', 'eng-GB'], 'fossil_exit_ar' => ['ara-SA', 'eng-GB']]);
        $mattcch = $this->site(['mattcch' => ['eng-GB'], 'mattcch_fr' => ['fre-FR', 'eng-GB']]);

        self::assertSame(['en', 'fr', 'ar'], SiteLanguages::of($fuelexit));
        self::assertSame(['en', 'fr'], SiteLanguages::of($mattcch));
    }

    public function testASiteWithoutLanguageGetsEnglish(): void
    {
        self::assertSame(['en'], SiteLanguages::of($this->site([])));
    }

    public function testDefaultTextsExistOnlyForTheGivenLanguagesWithEnglishAsFallback(): void
    {
        $texts = DefaultPolicy::policyTextsFor(['fr', 'de']);

        self::assertSame(['fr', 'de'], array_keys($texts));
        self::assertSame('Tout accepter', $texts['fr']['accept']);
        self::assertSame('Accept all', $texts['de']['accept']);
        self::assertSame(['fr', 'de'], array_keys(DefaultPolicy::categoryTextsFor(['fr', 'de'])['analytics']));
        self::assertSame('Analytics', DefaultPolicy::categoryTextsFor(['fr', 'de'])['analytics']['de']['name']);
    }

    public function testTheEditorOffersTheLanguagesOfTheSiteOnly(): void
    {
        $store = new class implements PolicyStore {
            public function policy(string $site): ?PolicyRecord
            {
                return new PolicyRecord($site);
            }

            public function categories(string $site): array
            {
                return [];
            }

            public function services(string $site): array
            {
                return [];
            }

            public function cookies(string $site): array
            {
                return [];
            }

            public function translations(string $kind, string $ownerId): array
            {
                return $kind === 'policy' ? DefaultPolicy::policyTexts() : [];
            }
        };
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findBy')->willReturn([]);
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($repository);
        $editor = new PolicyEditor($em, $store, new ConsentGate([]));

        $document = $editor->read($this->site(['mattcch' => ['eng-GB'], 'mattcch_fr' => ['fre-FR', 'eng-GB']]));

        self::assertSame(['en', 'fr'], $document['languages']);
        self::assertSame(['en', 'fr', 'ar'], array_keys($document['texts']), 'the texts of other languages are kept, not lost');
    }
}
