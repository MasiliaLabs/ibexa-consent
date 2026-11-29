<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * The consent of the cookies, one policy per site of the registry (masilia_consent_*). A table that exists is left as it is.
 *
 * @internal
 */
final class Version20261123000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the masilia_consent_* tables (policy, category, service, cookie, translation, log, snapshot, stat) when they do not exist yet.';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'These tables are created for MySQL / MariaDB.');

        $tail = ') DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB';

        $this->addSql(<<<SQL
            CREATE TABLE IF NOT EXISTS masilia_consent_policy (
                site_identifier VARCHAR(190) NOT NULL,
                version INT NOT NULL,
                status VARCHAR(10) NOT NULL,
                retention_days INT NOT NULL,
                cookie_name VARCHAR(80) NOT NULL,
                style JSON NOT NULL,
                updated_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
                PRIMARY KEY(site_identifier)
            $tail
            SQL);
        $this->addSql(<<<SQL
            CREATE TABLE IF NOT EXISTS masilia_consent_category (
                id INT AUTO_INCREMENT NOT NULL,
                site_identifier VARCHAR(190) NOT NULL,
                identifier VARCHAR(60) NOT NULL,
                required TINYINT(1) NOT NULL,
                default_enabled TINYINT(1) NOT NULL,
                position INT NOT NULL,
                UNIQUE INDEX masilia_consent_category_uniq (site_identifier, identifier),
                PRIMARY KEY(id)
            $tail
            SQL);
        $this->addSql(<<<SQL
            CREATE TABLE IF NOT EXISTS masilia_consent_service (
                id INT AUTO_INCREMENT NOT NULL,
                site_identifier VARCHAR(190) NOT NULL,
                provider VARCHAR(60) NOT NULL,
                instance VARCHAR(40) NOT NULL DEFAULT '',
                category_identifier VARCHAR(60) NOT NULL,
                settings JSON NOT NULL,
                enabled TINYINT(1) NOT NULL,
                UNIQUE INDEX masilia_consent_service_uniq (site_identifier, provider, instance),
                PRIMARY KEY(id)
            $tail
            SQL);
        $this->addSql(<<<SQL
            CREATE TABLE IF NOT EXISTS masilia_consent_cookie (
                id INT AUTO_INCREMENT NOT NULL,
                site_identifier VARCHAR(190) NOT NULL,
                pattern VARCHAR(190) NOT NULL,
                category_identifier VARCHAR(60) NOT NULL,
                provider VARCHAR(60) DEFAULT NULL,
                lifetime VARCHAR(60) DEFAULT NULL,
                INDEX masilia_consent_cookie_site (site_identifier),
                PRIMARY KEY(id)
            $tail
            SQL);
        $this->addSql(<<<SQL
            CREATE TABLE IF NOT EXISTS masilia_consent_translation (
                owner_kind VARCHAR(10) NOT NULL,
                owner_id VARCHAR(190) NOT NULL,
                language_code VARCHAR(10) NOT NULL,
                texts JSON NOT NULL,
                PRIMARY KEY(owner_kind, owner_id, language_code)
            $tail
            SQL);
        $this->addSql(<<<SQL
            CREATE TABLE IF NOT EXISTS masilia_consent_log (
                id BIGINT AUTO_INCREMENT NOT NULL,
                site_identifier VARCHAR(190) NOT NULL,
                siteaccess VARCHAR(100) NOT NULL,
                version INT NOT NULL,
                choices JSON NOT NULL,
                action VARCHAR(12) NOT NULL DEFAULT 'custom',
                ip VARCHAR(45) DEFAULT NULL,
                created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
                INDEX masilia_consent_log_site (site_identifier, created_at),
                PRIMARY KEY(id)
            $tail
            SQL);
        // Daily counts of the choices (numbers only: they survive the purge of the log).
        $this->addSql(<<<SQL
            CREATE TABLE IF NOT EXISTS masilia_consent_stat (
                site_identifier VARCHAR(190) NOT NULL,
                day DATE NOT NULL COMMENT '(DC2Type:date_immutable)',
                version INT NOT NULL,
                category VARCHAR(60) NOT NULL,
                accepted INT NOT NULL,
                refused INT NOT NULL,
                PRIMARY KEY(site_identifier, day, version, category)
            $tail
            SQL);
        // What was published: the document the editor wrote and the configuration the visitors get, frozen at each publication.
        $this->addSql(<<<SQL
            CREATE TABLE IF NOT EXISTS masilia_consent_snapshot (
                id INT AUTO_INCREMENT NOT NULL,
                site_identifier VARCHAR(190) NOT NULL,
                version INT NOT NULL,
                source_hash VARCHAR(64) NOT NULL,
                payload JSON NOT NULL,
                created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
                UNIQUE INDEX masilia_consent_snapshot_uniq (site_identifier, version),
                PRIMARY KEY(id)
            $tail
            SQL);
    }

    public function down(Schema $schema): void
    {
        foreach (['stat', 'snapshot', 'log', 'translation', 'cookie', 'service', 'category', 'policy'] as $table) {
            $this->addSql('DROP TABLE IF EXISTS masilia_consent_'.$table);
        }
    }
}
