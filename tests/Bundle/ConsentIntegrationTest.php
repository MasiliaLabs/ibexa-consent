<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Bundle;

use DateTimeImmutable;
use Ibexa\Core\MVC\Symfony\SiteAccess;
use Masilia\Bundle\IbexaConsent\Consent\RequestConsentReader;
use Masilia\Bundle\IbexaConsent\Controller\Front\ConsentLogController;
use Masilia\Contracts\IbexaConsent\Event\ConsentRecorded;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\IbexaConsent\Config\ConfigBuilder;
use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Persistence\Entity\LogRecord;
use Masilia\IbexaConsent\Persistence\Entity\SnapshotRecord;
use Masilia\IbexaConsent\Persistence\LogStore;
use Masilia\IbexaConsent\Policy\LogRecorder;
use Masilia\IbexaConsent\Policy\PolicyDocuments;
use Masilia\IbexaConsent\Provider\Ga4Provider;
use Masilia\IbexaConsent\Settings\Settings;
use Masilia\IbexaConsent\Snapshot\DocumentFingerprint;
use Masilia\IbexaConsent\Snapshot\SnapshotBuilder;
use Masilia\IbexaConsent\Tests\Support\Fixtures;
use Masilia\IbexaConsent\Tests\Support\InMemorySnapshots;
use Masilia\IbexaConsent\Tests\Support\InMemoryStats;
use Masilia\IbexaConsent\Text\TextPicker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/** What the host and other packages use: the reader of the consent of the request, and the event sent when a visitor chooses. */
final class ConsentIntegrationTest extends TestCase
{
    private function snapshots(): InMemorySnapshots
    {
        $document = (new PolicyDocuments(Fixtures::store()))->read(Fixtures::mattcch());

        return new InMemorySnapshots(new SnapshotRecord('mattcch_group', 3, DocumentFingerprint::of($document), ['source' => $document, 'config' => (new SnapshotBuilder(new ConsentGate([new Ga4Provider()])))->build($document, 3)]));
    }

    private function registry(): SiteRegistry
    {
        $registry = $this->createStub(SiteRegistry::class);
        $registry->method('list')->willReturn([Fixtures::mattcch()]);

        return $registry;
    }

    private function reader(Request $request): RequestConsentReader
    {
        $document = new PolicyDocuments(Fixtures::store());
        $stack = new RequestStack([$request]);

        return new RequestConsentReader($stack, new ConfigBuilder($this->registry(), $this->snapshots(), $document, new SnapshotBuilder(new ConsentGate([])), new TextPicker()));
    }

    private function request(string $cookie, string $siteaccess = 'mattcch'): Request
    {
        $request = new Request([], [], ['siteaccess' => new SiteAccess($siteaccess)], $cookie === '' ? [] : ['masilia_consent' => $cookie]);

        return $request;
    }

    public function testTheReaderSaysWhatTheVisitorOfTheRequestAgreedTo(): void
    {
        $reader = $this->reader($this->request('{"v":3,"c":{"necessary":true,"analytics":true},"t":1}'));

        self::assertTrue($reader->granted('analytics'));
        self::assertFalse($reader->granted('marketing'));
        self::assertSame(['necessary' => true, 'analytics' => true], $reader->choices());
    }

    public function testNothingIsGrantedWithoutACookieForTheCurrentVersionOrOnAnAdminSiteaccess(): void
    {
        self::assertFalse($this->reader($this->request(''))->granted('analytics'));
        self::assertFalse($this->reader($this->request('{"v":2,"c":{"analytics":true},"t":1}'))->granted('analytics'), 'given for version 2, the policy is at 3');
        self::assertFalse($this->reader($this->request('{"v":3,"c":{"analytics":true},"t":1}', 'admin_mattcch'))->granted('analytics'));
    }

    private function logController(?ConsentRecorded &$heard, ?ArrayAdapter $cache = null): ConsentLogController
    {
        $store = new class implements LogStore {
            public function add(LogRecord $entry): void
            {
            }

            public function purgeOlderThan(DateTimeImmutable $date): int
            {
                return 0;
            }

            public function recent(string $site, int $limit): array
            {
                return [];
            }
        };
        $events = new EventDispatcher();
        $events->addListener(ConsentRecorded::class, static function (ConsentRecorded $event) use (&$heard): void {
            $heard = $event;
        });

        return new ConsentLogController($this->registry(), new LogRecorder($store, $this->snapshots(), new Settings(), new InMemoryStats()), $events, $cache ?? new ArrayAdapter());
    }

    private function post(array $body, string $siteaccess = 'mattcch'): Request
    {
        $request = Request::create('/masilia/consent/log', 'POST', [], [], [], [], json_encode($body, JSON_THROW_ON_ERROR));
        $request->attributes->set('siteaccess', new SiteAccess($siteaccess));

        return $request;
    }

    public function testAValidChoiceIsAnsweredWith204AndSentToTheListeners(): void
    {
        $heard = null;
        $response = ($this->logController($heard))($this->post(['version' => 3, 'choices' => ['necessary' => true, 'analytics' => true]]));

        self::assertSame(204, $response->getStatusCode());
        self::assertNotNull($heard);
        self::assertSame('mattcch_group', $heard->site);
        self::assertSame('accept_all', $heard->action);
        self::assertSame(['necessary' => true, 'analytics' => true], $heard->choices);
    }

    public function testAnInvalidChoiceIsRefusedAndNobodyHearsOfIt(): void
    {
        $heard = null;
        $controller = $this->logController($heard);

        self::assertSame(422, $controller($this->post(['version' => 1, 'choices' => ['necessary' => true]]))->getStatusCode());
        self::assertSame(400, $controller($this->post(['choices' => []]))->getStatusCode());
        self::assertSame(404, $controller($this->post(['version' => 3, 'choices' => ['necessary' => true]], 'admin_mattcch'))->getStatusCode());
        self::assertNull($heard);
    }

    public function testAnAddressCannotFloodTheLogOrTheCounts(): void
    {
        $heard = null;
        $controller = $this->logController($heard, new ArrayAdapter());
        $body = ['version' => 3, 'choices' => ['necessary' => true, 'analytics' => true]];

        $statuses = [];
        for ($i = 0; $i < 32; ++$i) {
            $statuses[] = $controller($this->post($body))->getStatusCode();
        }

        self::assertSame(30, count(array_keys($statuses, 204, true)), 'thirty choices a minute from one address');
        self::assertSame([429, 429], array_slice($statuses, 30));
    }

    public function testAChoiceThatSaysItComesFromAnotherSiteIsRefused(): void
    {
        $heard = null;
        $request = $this->post(['version' => 3, 'choices' => ['necessary' => true]]);
        $request->headers->set('Origin', 'https://evil.example.org');
        self::assertSame(403, $this->logController($heard)($request)->getStatusCode());
        self::assertNull($heard);

        $same = $this->post(['version' => 3, 'choices' => ['necessary' => true]]);
        $same->headers->set('Origin', 'http://localhost');
        self::assertSame(204, $this->logController($heard)($same)->getStatusCode(), 'the same host passes');
    }
}
