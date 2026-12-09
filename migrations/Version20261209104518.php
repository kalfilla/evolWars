<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209104518 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Identificadores estables del lector y del actor en el historial de avisos.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE read_history ADD reader_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE read_history ADD performed_by_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE read_history ADD CONSTRAINT FK_9B5D12C71717D737 FOREIGN KEY (reader_id) REFERENCES users (id) ON DELETE SET NULL NOT DEFERRABLE');
        $this->addSql('ALTER TABLE read_history ADD CONSTRAINT FK_9B5D12C72E65C292 FOREIGN KEY (performed_by_id) REFERENCES users (id) ON DELETE SET NULL NOT DEFERRABLE');
        $this->addSql('CREATE INDEX IDX_9B5D12C71717D737 ON read_history (reader_id)');
        $this->addSql('CREATE INDEX IDX_9B5D12C72E65C292 ON read_history (performed_by_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE read_history DROP CONSTRAINT FK_9B5D12C71717D737');
        $this->addSql('ALTER TABLE read_history DROP CONSTRAINT FK_9B5D12C72E65C292');
        $this->addSql('DROP INDEX IDX_9B5D12C71717D737');
        $this->addSql('DROP INDEX IDX_9B5D12C72E65C292');
        $this->addSql('ALTER TABLE read_history DROP reader_id');
        $this->addSql('ALTER TABLE read_history DROP performed_by_id');
    }
}
