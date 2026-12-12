<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261212193000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Persist terminal defeat and colonist death events';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE worlds DROP CONSTRAINT chk_worlds_status');
        $this->addSql("ALTER TABLE worlds ADD CONSTRAINT chk_worlds_status CHECK (status IN ('running', 'paused', 'completed', 'defeated'))");
        $this->addSql('ALTER TABLE simulation_events DROP CONSTRAINT chk_simulation_events_type');
        $this->addSql("ALTER TABLE simulation_events ADD CONSTRAINT chk_simulation_events_type CHECK (event_type IN ('power_shortage', 'building_input_shortage', 'food_shortage', 'oxygen_shortage', 'water_shortage', 'storage_overflow', 'colonist_died'))");
    }

    public function down(Schema $schema): void
    {
        $defeatedWorlds = (int) $this->connection->fetchOne("SELECT COUNT(*) FROM worlds WHERE status = 'defeated'");
        $this->abortIf($defeatedWorlds > 0, 'Cannot remove defeated status while defeated worlds exist.');
        $deathEvents = (int) $this->connection->fetchOne("SELECT COUNT(*) FROM simulation_events WHERE event_type = 'colonist_died'");
        $this->abortIf($deathEvents > 0, 'Cannot remove colonist death events while event history refers to them.');
        $this->addSql('ALTER TABLE simulation_events DROP CONSTRAINT chk_simulation_events_type');
        $this->addSql("ALTER TABLE simulation_events ADD CONSTRAINT chk_simulation_events_type CHECK (event_type IN ('power_shortage', 'building_input_shortage', 'food_shortage', 'oxygen_shortage', 'water_shortage', 'storage_overflow'))");
        $this->addSql('ALTER TABLE worlds DROP CONSTRAINT chk_worlds_status');
        $this->addSql("ALTER TABLE worlds ADD CONSTRAINT chk_worlds_status CHECK (status IN ('running', 'paused', 'completed'))");
    }
}
