<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210103000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store optional Counter-Strike match modes, starting sides and half scores.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE events ADD starting_side VARCHAR(2) DEFAULT NULL, ADD match_mode VARCHAR(8) DEFAULT NULL, ADD round_halves JSON DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE events DROP starting_side, DROP match_mode, DROP round_halves');
    }
}
