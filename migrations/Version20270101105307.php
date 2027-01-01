<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270101105307 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add contact messages, category icons and product features';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE contact_message (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL, email VARCHAR(180) NOT NULL, message CLOB NOT NULL, created_at DATETIME NOT NULL)');
        $this->addSql('ALTER TABLE category ADD COLUMN icon VARCHAR(30) DEFAULT \'tag\' NOT NULL');
        $this->addSql('ALTER TABLE product ADD COLUMN features CLOB DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE contact_message');
        $this->addSql('ALTER TABLE category DROP COLUMN icon');
        $this->addSql('ALTER TABLE product DROP COLUMN features');
    }
}
