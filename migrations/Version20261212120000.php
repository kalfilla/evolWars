<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261212120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add scoped default servers, multiple announcement destinations, and explicit acknowledgements.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ew_group_teams ADD default_server_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE ew_group_squads ADD default_server_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE ew_announcement_notices ADD acknowledgement_required BOOLEAN DEFAULT FALSE NOT NULL');
        $this->addSql('ALTER TABLE ew_announcement_read_receipts ADD acknowledged_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL');
        foreach (['team', 'squad'] as $scope) {
            $table = "ew_announcement_{$scope}_audience";
            $this->addSql("CREATE TABLE $table (
                announcement_id INT NOT NULL REFERENCES ew_announcement_notices (id) ON DELETE CASCADE,
                {$scope}_id INT NOT NULL REFERENCES ew_group_{$scope}s (id) ON DELETE RESTRICT,
                PRIMARY KEY (announcement_id, {$scope}_id)
            )");
            $this->addSql("CREATE INDEX ON $table ({$scope}_id)");
            $this->addSql("INSERT INTO $table (announcement_id, {$scope}_id)
                SELECT id, {$scope}_id FROM ew_announcement_notices WHERE {$scope}_id IS NOT NULL");
        }
    }

    public function down(Schema $schema): void
    {
        $this->abortIf((bool) $this->connection->fetchOne(
            'SELECT 1 FROM (
                SELECT announcement_id FROM ew_announcement_team_audience
                UNION ALL SELECT announcement_id FROM ew_announcement_squad_audience
            ) scopes GROUP BY announcement_id HAVING COUNT(*) > 1 LIMIT 1',
        ), 'Resolve announcements with multiple destinations before rolling back.');
        foreach (['team', 'squad'] as $scope) {
            $this->addSql("UPDATE ew_announcement_notices notice SET {$scope}_id = scope.{$scope}_id
                FROM ew_announcement_{$scope}_audience scope WHERE notice.id = scope.announcement_id");
            $this->addSql("DROP TABLE ew_announcement_{$scope}_audience");
        }
        $this->addSql('DELETE FROM ew_announcement_read_history WHERE action = \'ack\'');
        $this->addSql('ALTER TABLE ew_announcement_read_receipts DROP acknowledged_at');
        $this->addSql('ALTER TABLE ew_announcement_notices DROP acknowledgement_required');
        $this->addSql('ALTER TABLE ew_group_squads DROP default_server_id');
        $this->addSql('ALTER TABLE ew_group_teams DROP default_server_id');
    }
}
