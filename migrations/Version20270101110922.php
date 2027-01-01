<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270101110922 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add photo credits to products';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE product ADD COLUMN photographer VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE product ADD COLUMN photo_url VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE product DROP COLUMN photographer');
        $this->addSql('ALTER TABLE product DROP COLUMN photo_url');
    }
}
