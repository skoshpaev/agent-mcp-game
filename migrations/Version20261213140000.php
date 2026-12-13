<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261213140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Persist deterministic balance and weather settings per mission';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE worlds ADD game_settings JSONB NOT NULL DEFAULT '{}'::jsonb");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE worlds DROP game_settings');
    }
}
