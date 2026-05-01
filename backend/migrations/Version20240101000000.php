<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20240101000000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE clients (
            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            company VARCHAR(255) NOT NULL,
            address VARCHAR(500) DEFAULT NULL
        )');

        $this->addSql('CREATE TABLE invoices (
            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            client_id INTEGER NOT NULL,
            created_at DATETIME NOT NULL,
            total NUMERIC(10,2) NOT NULL,
            CONSTRAINT FK_6A2F2F95A76ED395 FOREIGN KEY (client_id) REFERENCES clients (id) NOT DEFERRABLE INITIALLY IMMEDIATE
        )');

        $this->addSql('CREATE INDEX IDX_6A2F2F95A76ED395 ON invoices (client_id)');

        $this->addSql('CREATE TABLE invoice_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            invoice_id INTEGER NOT NULL,
            description VARCHAR(500) NOT NULL,
            quantity NUMERIC(10,2) NOT NULL,
            unit_price NUMERIC(10,2) NOT NULL,
            subtotal NUMERIC(10,2) NOT NULL,
            CONSTRAINT FK_E238A57E2989F1FD FOREIGN KEY (invoice_id) REFERENCES invoices (id) NOT DEFERRABLE INITIALLY IMMEDIATE
        )');

        $this->addSql('CREATE INDEX IDX_E238A57E2989F1FD ON invoice_items (invoice_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE invoice_items');
        $this->addSql('DROP TABLE invoices');
        $this->addSql('DROP TABLE clients');
    }
}
