<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261212190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Persist each world star distance for deterministic solar output';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE worlds ADD star_distance_milli_au INT DEFAULT 1000 NOT NULL');
        $this->addSql('ALTER TABLE worlds ADD CONSTRAINT chk_worlds_star_distance CHECK (star_distance_milli_au BETWEEN 500 AND 2000)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE worlds DROP CONSTRAINT chk_worlds_star_distance');
        $this->addSql('ALTER TABLE worlds DROP star_distance_milli_au');
    }
}
