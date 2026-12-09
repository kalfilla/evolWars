<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209140405 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Carga inicial de tipos, juegos, mapas y tipos de evento.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("INSERT INTO catalog_entries (kind, name, code) VALUES ('game-type', 'Shooter', 'shooter'), ('game-type', 'MMORPG', 'mmorpg')");
        foreach ([
            ['shooter', 'Counter-Strike 2', 'CS2'],
            ['shooter', 'Counter-Strike:GO', 'CS:GO'],
            ['shooter', 'Counter-Strike: Source', 'CS:Source'],
            ['mmorpg', 'World of Warcraft', 'WoW'],
        ] as [$type, $name, $code]) {
            $this->addSql("INSERT INTO catalog_entries (kind, name, code, parent_id) SELECT 'game', ?, ?, id FROM catalog_entries WHERE kind = 'game-type' AND code = ?", [$name, $code, $type]);
        }
        foreach ([
            ['shooter', 'Oficial', 'war'], ['shooter', 'Entreno', 'training'],
            ['mmorpg', 'Raid', 'other'], ['mmorpg', 'Party', 'other'], ['mmorpg', 'Entreno', 'training'],
        ] as [$type, $name, $code]) {
            $this->addSql("INSERT INTO catalog_entries (kind, name, code, parent_id) SELECT 'event-type', ?, ?, id FROM catalog_entries WHERE kind = 'game-type' AND code = ?", [$name, $code, $type]);
        }
        foreach ([
            'CS2' => 'de_ancient de_anubis de_cache de_dust2 de_inferno de_mirage de_nuke de_overpass de_train de_vertigo cs_italy cs_office ar_baggage ar_pool_day ar_shoots',
            'CS:GO' => 'de_ancient de_anubis de_cache de_cbble de_dust2 de_inferno de_mirage de_nuke de_overpass de_train de_vertigo de_dust de_aztec de_shortdust de_shortnuke cs_agency cs_assault cs_italy cs_militia cs_office cs_insertion ar_baggage ar_lake ar_monastery ar_safehouse ar_shoots ar_stmarc',
            'CS:Source' => 'cs_assault cs_compound cs_havana cs_italy cs_militia cs_office de_aztec de_cbble de_chateau de_dust de_dust2 de_inferno de_nuke de_piranesi de_port de_prodigy de_tides de_train',
        ] as $game => $maps) {
            foreach (explode(' ', $maps) as $map) {
                $this->addSql("INSERT INTO catalog_entries (kind, name, code, parent_id) SELECT 'map', ?, '', id FROM catalog_entries WHERE kind = 'game' AND code = ?", [$map, $game]);
            }
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('La reversión podría borrar catálogos que ya estén en uso.');
    }
}
