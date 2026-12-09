<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209140408 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Identifica las filas importadas de v1 y las filas generadas para demostración.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE dataset_records (dataset VARCHAR(32) NOT NULL, kind VARCHAR(32) NOT NULL,
            source_key VARCHAR(255) NOT NULL, entity_id INT DEFAULT NULL, metadata JSON NOT NULL,
            PRIMARY KEY (dataset, kind, source_key))');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf((int) $this->connection->fetchOne('SELECT COUNT(*) FROM dataset_records') > 0,
            'Hay datos importados o de demostración con trazabilidad activa.');
        $this->addSql('DROP TABLE dataset_records');
    }
}
