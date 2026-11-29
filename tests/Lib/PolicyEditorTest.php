<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Masilia\Contracts\IbexaConsent\CookieDetail;
use Masilia\Contracts\IbexaConsent\ScriptSpec;
use Masilia\Contracts\IbexaConsent\ServiceDefinition;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteAccessDefinition;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Policy\PolicyDocuments;
use Masilia\IbexaConsent\Policy\PolicyEditor;
use Masilia\IbexaConsent\Tests\Support\Fixtures;
use Masilia\IbexaConsent\Tests\Support\InMemorySnapshots;
use Masilia\IbexaConsent\Tests\Support\RecordingWriter;
use PHPUnit\Framework\TestCase;

final class PolicyEditorTest extends TestCase
{
    private function editor(ConsentServiceProvider ...$providers): PolicyEditor
    {
        $store = Fixtures::store();
        $snapshots = new InMemorySnapshots();

        return new PolicyEditor($store, new PolicyDocuments($store), $snapshots, new RecordingWriter($store, $snapshots), new ConsentGate($providers));
    }

    public function testTheCatalogueTellsWhatEachCookieAndStorageKeyIsFor(): void
    {
        $provider = new class implements ConsentServiceProvider {
            public function definition(): ServiceDefinition
            {
                return new ServiceDefinition(
                    'acme_chat',
                    'Acme Chat',
                    'preferences',
                    cookies: ['acme_*'],
                    details: [
                        'acme_*' => new CookieDetail(['en' => 'Keeps the conversation', 'fr' => 'Garde la conversation'], ['en' => '1 year', 'fr' => '1 an']),
                        'acme_open' => new CookieDetail(['en' => 'Remembers the window'], []),
                    ],
                    storage: ['acme_open'],
                );
            }

            public function script(array $settings): ?ScriptSpec
            {
                return null;
            }
        };

        $entry = $this->editor($provider)->read(Fixtures::mattcch())['catalogue'][0];

        self::assertSame(['acme_open'], $entry['storage']);
        self::assertSame(['purpose' => ['en' => 'Keeps the conversation', 'fr' => 'Garde la conversation'], 'expiry' => ['en' => '1 year', 'fr' => '1 an']], $entry['details']['acme_*']);
        self::assertSame(['purpose' => ['en' => 'Remembers the window'], 'expiry' => []], $entry['details']['acme_open']);
    }

    public function testTheEditorSaysWhetherTheSiteHasAFront(): void
    {
        $withFront = $this->editor()->read(Fixtures::mattcch());
        self::assertTrue($withFront['hasFront']);

        $withoutFront = new Site('lab_group', 'Lab', SiteStatus::Draft, 2, 'standard', [], adminSiteaccesses: [new SiteAccessDefinition('admin_lab', ['eng-GB'], 'admin.lab.test')]);
        self::assertFalse($this->editor()->read($withoutFront)['hasFront']);
    }

    public function testAServiceWithoutDetailsHasNone(): void
    {
        $provider = new class implements ConsentServiceProvider {
            public function definition(): ServiceDefinition
            {
                return new ServiceDefinition('plain', 'Plain', 'analytics', cookies: ['p']);
            }

            public function script(array $settings): ?ScriptSpec
            {
                return null;
            }
        };

        $entry = $this->editor($provider)->read(Fixtures::mattcch())['catalogue'][0];

        self::assertSame([], $entry['details']);
        self::assertSame([], $entry['storage']);
    }
}
