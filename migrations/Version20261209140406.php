<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209140406 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Añade mapas jugables del manifiesto del cliente de Counter-Strike 2.';
    }

    public function up(Schema $schema): void
    {
        foreach (['ar_shoots_night', 'de_ancient_night', 'de_cbble', 'de_debris', 'de_eldorado', 'de_poseidon', 'rush_001'] as $name) {
            $this->addSql(
                "INSERT INTO catalog_entries (kind, name, code, parent_id)
                 SELECT 'map', ?, '', id FROM catalog_entries WHERE kind = 'game' AND code = 'CS2'
                 ON CONFLICT DO NOTHING",
                [$name],
            );
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('La reversión podría borrar mapas que ya estén en uso.');
    }
}
