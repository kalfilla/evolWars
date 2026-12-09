<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209103301 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ocultación individual de avisos ya leídos.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE read_receipts ADD hidden_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE read_receipts DROP hidden_at');
    }
}
