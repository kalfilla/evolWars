<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Links safely recognizable legacy province text to the seeded Spanish location catalog. */
final class Version20261210150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Backfill exact legacy province matches to the Spanish location catalog.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE ew_auth_users u SET country_id = c.id, province_id = p.id FROM ew_catalog_entries p JOIN ew_catalog_entries c ON c.kind = 'country' AND c.code = 'ES' WHERE p.kind = 'province' AND p.parent_id = c.id AND u.province_id IS NULL AND lower(btrim(u.province)) = lower(p.name)");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE ew_auth_users u SET country_id = NULL, province_id = NULL FROM ew_catalog_entries p WHERE p.kind = 'province' AND u.province_id = p.id AND lower(btrim(u.province)) = lower(p.name)");
    }
}
