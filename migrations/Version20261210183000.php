<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210183000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Persist building configuration in historical colony snapshots';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE turn_snapshots ADD buildings JSON NOT NULL DEFAULT '[]'");
        $this->addSql('ALTER TABLE turn_snapshots ALTER buildings DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE turn_snapshots DROP buildings');
    }
}
