<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261213160000 extends AbstractMigration
{
    private const array PREVIOUS_EVENT_TYPES = [
        'power_shortage', 'building_input_shortage', 'food_shortage', 'oxygen_shortage', 'water_shortage', 'storage_overflow', 'colonist_died',
        'stock_spoiled', 'storm_started', 'storm_ended', 'lightning_strike', 'meteorite_strike', 'meteorite_intercepted',
    ];

    public function getDescription(): string
    {
        return 'Record when buildings are blocked by the missing Airlock';
    }

    public function up(Schema $schema): void
    {
        $eventTypes = [...self::PREVIOUS_EVENT_TYPES, 'airlock_required'];
        $allowedEvents = "'".implode("', '", $eventTypes)."'";

        $this->addSql('ALTER TABLE simulation_events DROP CONSTRAINT chk_simulation_events_type');
        $this->addSql(sprintf('ALTER TABLE simulation_events ADD CONSTRAINT chk_simulation_events_type CHECK (event_type IN (%s))', $allowedEvents));
    }

    public function down(Schema $schema): void
    {
        $eventCount = (int) $this->connection->fetchOne("SELECT COUNT(*) FROM simulation_events WHERE event_type = 'airlock_required'");
        $this->abortIf($eventCount > 0, 'Cannot remove the Airlock-required event type while history contains such events.');

        $allowedEvents = "'".implode("', '", self::PREVIOUS_EVENT_TYPES)."'";
        $this->addSql('ALTER TABLE simulation_events DROP CONSTRAINT chk_simulation_events_type');
        $this->addSql(sprintf('ALTER TABLE simulation_events ADD CONSTRAINT chk_simulation_events_type CHECK (event_type IN (%s))', $allowedEvents));
    }
}
