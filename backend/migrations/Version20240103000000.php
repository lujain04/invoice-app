<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20240103000000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('DELETE FROM invoice_items');
        $this->addSql('DELETE FROM invoices');
        $this->addSql('DELETE FROM clients');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_clients_name ON clients (name)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_clients_name');
    }
}
