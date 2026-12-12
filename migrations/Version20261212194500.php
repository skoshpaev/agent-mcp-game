<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261212194500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Allow perishable stock spoilage events';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE simulation_events DROP CONSTRAINT chk_simulation_events_type');
        $this->addSql("ALTER TABLE simulation_events ADD CONSTRAINT chk_simulation_events_type CHECK (event_type IN ('power_shortage', 'building_input_shortage', 'food_shortage', 'oxygen_shortage', 'water_shortage', 'storage_overflow', 'colonist_died', 'stock_spoiled'))");
    }

    public function down(Schema $schema): void
    {
        $spoilageEvents = (int) $this->connection->fetchOne("SELECT COUNT(*) FROM simulation_events WHERE event_type = 'stock_spoiled'");
        $this->abortIf($spoilageEvents > 0, 'Cannot remove spoilage events while event history refers to them.');
        $this->addSql('ALTER TABLE simulation_events DROP CONSTRAINT chk_simulation_events_type');
        $this->addSql("ALTER TABLE simulation_events ADD CONSTRAINT chk_simulation_events_type CHECK (event_type IN ('power_shortage', 'building_input_shortage', 'food_shortage', 'oxygen_shortage', 'water_shortage', 'storage_overflow', 'colonist_died'))");
    }
}
