<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209103037 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Convocatorias, desglose por mitades y restricciones del dominio v3.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE attendance ADD selected BOOLEAN DEFAULT FALSE NOT NULL');
        $this->addSql('ALTER TABLE attendance ALTER selected DROP DEFAULT');
        $this->addSql('ALTER TABLE attendance ALTER status DROP NOT NULL');
        $this->addSql("ALTER TABLE memberships ADD CONSTRAINT v3_membership_scope CHECK (num_nonnulls(team_id, squad_id) = 1 AND role IN ('member', 'war-arranger', 'admin', 'owner') AND (team_id IS NULL OR role <> 'war-arranger') AND state IN ('invited', 'active'))");
        $this->addSql('CREATE UNIQUE INDEX v3_membership_team_unique ON memberships (user_id, team_id)');
        $this->addSql('CREATE UNIQUE INDEX v3_membership_squad_unique ON memberships (user_id, squad_id)');
        $this->addSql("ALTER TABLE events ADD CONSTRAINT v3_event_domain CHECK (starts_at < ends_at AND type IN ('war', 'training', 'other') AND status IN ('draft', 'published', 'cancelled') AND num_nonnulls(rounds_won, rounds_lost) IN (0, 2))");
        $this->addSql("ALTER TABLE attendance ADD CONSTRAINT v3_attendance_status CHECK (status IN ('confirmed', 'declined', 'tentative'))");
        $this->addSql('ALTER TABLE player_results ADD first_frags INT DEFAULT NULL');
        $this->addSql('ALTER TABLE player_results ADD second_frags INT DEFAULT NULL');
        $this->addSql('ALTER TABLE player_results ADD first_deaths INT DEFAULT NULL');
        $this->addSql('ALTER TABLE player_results ADD second_deaths INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE attendance DROP CONSTRAINT v3_attendance_status');
        $this->addSql('ALTER TABLE events DROP CONSTRAINT v3_event_domain');
        $this->addSql('DROP INDEX v3_membership_team_unique');
        $this->addSql('DROP INDEX v3_membership_squad_unique');
        $this->addSql('ALTER TABLE memberships DROP CONSTRAINT v3_membership_scope');
        $this->addSql('DELETE FROM attendance WHERE status IS NULL');
        $this->addSql('ALTER TABLE attendance DROP selected');
        $this->addSql('ALTER TABLE attendance ALTER status SET NOT NULL');
        $this->addSql('ALTER TABLE player_results DROP first_frags');
        $this->addSql('ALTER TABLE player_results DROP second_frags');
        $this->addSql('ALTER TABLE player_results DROP first_deaths');
        $this->addSql('ALTER TABLE player_results DROP second_deaths');
    }
}
