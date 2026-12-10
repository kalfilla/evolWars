<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Adds the optional catalog-backed event difficulty while retaining legacy labels. */
final class Version20261209140409 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds catalog-backed event difficulty references.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE events ADD difficulty_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE events ADD CONSTRAINT FK_EVENTS_DIFFICULTY FOREIGN KEY (difficulty_id) REFERENCES catalog_entries (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_EVENTS_DIFFICULTY ON events (difficulty_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX IDX_EVENTS_DIFFICULTY');
        $this->addSql('ALTER TABLE events DROP CONSTRAINT FK_EVENTS_DIFFICULTY');
        $this->addSql('ALTER TABLE events DROP difficulty_id');
    }
}
