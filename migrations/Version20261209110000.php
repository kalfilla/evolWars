<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209110000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Eventos de teams independientes y avatar de usuario.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users ADD avatar TEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE events ADD team_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE events ALTER squad_id DROP NOT NULL');
        $this->addSql('ALTER TABLE events ADD CONSTRAINT FK_5387574A296CD8AE FOREIGN KEY (team_id) REFERENCES teams (id) ON DELETE RESTRICT');
        $this->addSql('CREATE INDEX IDX_5387574A296CD8AE ON events (team_id)');
        $this->addSql('ALTER TABLE events ADD CONSTRAINT v3_event_scope CHECK (num_nonnulls(team_id, squad_id) = 1)');
        $this->addSql('ALTER TABLE memberships DROP CONSTRAINT v3_membership_scope');
        $this->addSql("ALTER TABLE memberships ADD CONSTRAINT v3_membership_scope CHECK (num_nonnulls(team_id, squad_id) = 1 AND role IN ('member', 'war-arranger', 'admin', 'owner') AND state IN ('invited', 'active'))");
    }

    public function down(Schema $schema): void
    {
        $this->abortIf((bool) $this->connection->fetchOne("SELECT EXISTS (SELECT 1 FROM events WHERE team_id IS NOT NULL UNION ALL SELECT 1 FROM memberships WHERE team_id IS NOT NULL AND role = 'war-arranger')"),
            'Hay eventos o permisos de teams independientes. Conviértelos antes de revertir.');
        $this->addSql('ALTER TABLE events DROP CONSTRAINT v3_event_scope');
        $this->addSql('ALTER TABLE events DROP team_id');
        $this->addSql('ALTER TABLE events ALTER squad_id SET NOT NULL');
        $this->addSql('ALTER TABLE users DROP avatar');
        $this->addSql('ALTER TABLE memberships DROP CONSTRAINT v3_membership_scope');
        $this->addSql("ALTER TABLE memberships ADD CONSTRAINT v3_membership_scope CHECK (num_nonnulls(team_id, squad_id) = 1 AND role IN ('member', 'war-arranger', 'admin', 'owner') AND (team_id IS NULL OR role <> 'war-arranger') AND state IN ('invited', 'active'))");
    }
}
