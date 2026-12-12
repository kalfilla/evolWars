<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261212220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Replace singular event scope and scheduled starting side with event audiences and game-defined fields.';
    }

    public function up(Schema $schema): void
    {
        foreach (['team' => 'teams', 'squad' => 'squads'] as $scope => $table) {
            $this->addSql("CREATE TABLE ew_event_{$scope}_scope (event_id INT NOT NULL REFERENCES ew_event_events (id) ON DELETE CASCADE,
                {$scope}_id INT NOT NULL REFERENCES ew_group_$table (id) ON DELETE RESTRICT, PRIMARY KEY (event_id, {$scope}_id))");
            $this->addSql("CREATE INDEX ON ew_event_{$scope}_scope ({$scope}_id)");
            $this->addSql("INSERT INTO ew_event_{$scope}_scope SELECT id, {$scope}_id FROM ew_event_events WHERE {$scope}_id IS NOT NULL");
        }
        $this->addSql("ALTER TABLE ew_catalog_entries ADD event_fields JSON DEFAULT '[]' NOT NULL");
        $this->addSql("ALTER TABLE ew_event_events ADD field_schema JSON DEFAULT '[]' NOT NULL, ADD event_fields JSON DEFAULT '{}' NOT NULL, ADD result_fields JSON DEFAULT '{}' NOT NULL");
        $this->addSql(<<<'SQL'
            UPDATE ew_catalog_entries SET event_fields = '[{"key":"starting-side","label":"Bando inicial","phase":"result","type":"choice","required":false,"options":["CT","TT"],"order":10}]'
            WHERE kind = 'game' AND code IN ('CS2', 'CS:GO', 'CS:Source')
            SQL);
        $this->addSql("UPDATE ew_event_events e SET field_schema = g.event_fields FROM ew_catalog_entries g WHERE e.game_id = g.id");
        $this->addSql(<<<'SQL'
            UPDATE ew_event_events e SET result_fields = json_build_object('starting-side', e.starting_side)
            FROM ew_catalog_entries g WHERE e.game_id = g.id AND g.code IN ('CS2','CS:GO','CS:Source')
              AND e.rounds_won IS NOT NULL AND e.rounds_lost IS NOT NULL AND e.starting_side IN ('CT','TT')
            SQL);
        $this->addSql('ALTER TABLE ew_event_events DROP team_id, DROP squad_id, DROP starting_side');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('The old scope model cannot represent shared events or configured game fields.');
    }
}
