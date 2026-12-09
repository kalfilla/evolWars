<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209140407 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Añade los datos personales del perfil sin modificar las cuentas existentes.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users ADD first_name VARCHAR(100) DEFAULT NULL, ADD last_name VARCHAR(150) DEFAULT NULL,
            ADD birth_date DATE DEFAULT NULL, ADD address VARCHAR(255) DEFAULT NULL, ADD province VARCHAR(100) DEFAULT NULL,
            ADD phone VARCHAR(40) DEFAULT NULL, ADD website VARCHAR(255) DEFAULT NULL, ADD steam_id VARCHAR(100) DEFAULT NULL,
            ADD description TEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf((int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM users WHERE num_nonnulls(first_name, last_name, birth_date, address, province, phone, website, steam_id, description) > 0'
        ) > 0, 'Hay datos personales guardados en los perfiles.');
        $this->addSql('ALTER TABLE users DROP first_name, DROP last_name, DROP birth_date, DROP address, DROP province,
            DROP phone, DROP website, DROP steam_id, DROP description');
    }
}
