<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use Masilia\IbexaConsent\Persistence\DoctrinePolicyWriter;
use Masilia\IbexaConsent\Persistence\Entity\LogRecord;
use Masilia\IbexaConsent\Persistence\Entity\PolicyRecord;
use Masilia\IbexaConsent\Persistence\Entity\SnapshotRecord;
use PHPUnit\Framework\TestCase;

/** The writer against a real database (SQLite), through the mapping of the entities: what a delete leaves behind, and for whom. */
final class DoctrinePolicyWriterTest extends TestCase
{
    private const array SITE_TABLES = ['masilia_consent_policy', 'masilia_consent_category', 'masilia_consent_service', 'masilia_consent_cookie', 'masilia_consent_snapshot', 'masilia_consent_stat', 'masilia_consent_log'];

    private EntityManager $em;
    private Connection $connection;

    protected function setUp(): void
    {
        $config = ORMSetup::createAttributeMetadataConfiguration([dirname(__DIR__, 2).'/src/lib/Persistence/Entity'], true);
        $this->connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config);
        $this->em = new EntityManager($this->connection, $config);
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());
    }

    /** A published policy with a category, a service, a cookie, counts and a log entry. */
    private function fill(DoctrinePolicyWriter $writer, string $site): void
    {
        $writer->create(new PolicyRecord($site), ['en' => ['title' => 'Cookies', 'text' => 'x', 'accept' => 'a', 'reject' => 'r']], [
            ['identifier' => 'necessary', 'required' => true, 'defaultEnabled' => true, 'texts' => ['en' => ['name' => 'Necessary']]],
            ['identifier' => 'analytics', 'required' => false, 'defaultEnabled' => false, 'texts' => ['en' => ['name' => 'Analytics']]],
        ]);
        $writer->save($site, [
            'policy' => ['retentionDays' => 90, 'cookieName' => 'consent', 'style' => ['theme' => 'dark']],
            'texts' => ['en' => ['title' => 'Cookies', 'text' => 'x', 'accept' => 'a', 'reject' => 'r']],
            'categories' => [
                ['identifier' => 'necessary', 'required' => true, 'texts' => ['en' => ['name' => 'Necessary']]],
                ['identifier' => 'analytics', 'required' => false, 'defaultEnabled' => false, 'texts' => ['en' => ['name' => 'Analytics']]],
            ],
            'services' => [['provider' => 'ga4', 'instance' => '', 'category' => 'analytics', 'settings' => ['id' => 'G-ABC123'], 'enabled' => true]],
            'cookies' => [['pattern' => '_pref', 'category' => 'analytics', 'provider' => null, 'lifetime' => null, 'texts' => ['en' => ['description' => 'x']]]],
        ]);
        $writer->publish($site, static fn (int $version): SnapshotRecord => new SnapshotRecord($site, $version, 'hash', ['source' => [], 'config' => []]));
        $this->connection->insert('masilia_consent_stat', ['site_identifier' => $site, 'day' => '2026-11-26', 'version' => 1, 'category' => '*', 'accepted' => 2, 'refused' => 0]);
        $this->em->persist(new LogRecord($site, 'site', 1, ['analytics' => true]));
        $this->em->flush();
        $this->em->clear();
    }

    /** @return array<string, int> */
    private function rows(string $site): array
    {
        $counts = [];
        foreach (self::SITE_TABLES as $table) {
            $counts[$table] = (int) $this->connection->fetchOne(sprintf('SELECT COUNT(*) FROM %s WHERE site_identifier = ?', $table), [$site]);
        }

        return $counts;
    }

    private function texts(): int
    {
        return (int) $this->connection->fetchOne('SELECT COUNT(*) FROM masilia_consent_translation');
    }

    public function testASiteIsFilledInEveryTableTheTestLooksAt(): void
    {
        $this->fill(new DoctrinePolicyWriter($this->em), 'mattcch_group');

        self::assertSame(['masilia_consent_policy' => 1, 'masilia_consent_category' => 2, 'masilia_consent_service' => 1, 'masilia_consent_cookie' => 1, 'masilia_consent_snapshot' => 1, 'masilia_consent_stat' => 1, 'masilia_consent_log' => 1], $this->rows('mattcch_group'));
        self::assertGreaterThan(0, $this->texts());
    }

    public function testDeletingASiteRemovesEverythingKeptForItAndNothingOfAnotherSite(): void
    {
        $writer = new DoctrinePolicyWriter($this->em);
        $this->fill($writer, 'mattcch_group');
        $this->fill($writer, 'other_group');
        $other = $this->rows('other_group');
        $textsBoth = $this->texts();

        $writer->delete('mattcch_group');
        $this->em->clear();

        self::assertSame(array_fill_keys(self::SITE_TABLES, 0), $this->rows('mattcch_group'), 'nothing is left for the site');
        self::assertSame($other, $this->rows('other_group'), 'the other site is untouched');
        self::assertSame($textsBoth / 2, $this->texts(), 'the texts of the policy, of its categories and of its cookies went with it');
    }

    public function testDeletingASiteThatHasNothingIsHarmless(): void
    {
        $writer = new DoctrinePolicyWriter($this->em);
        $this->fill($writer, 'other_group');
        $before = $this->rows('other_group');

        $writer->delete('nobody');

        self::assertSame($before, $this->rows('other_group'));
    }
}
