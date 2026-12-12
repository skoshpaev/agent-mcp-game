<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261212195602 extends AbstractMigration
{
    private const array ACTIVE_BUILDING_TYPES = [
        'habitat', 'solar_array', 'battery_storage', 'oxygen_generator', 'water_extractor', 'greenhouse', 'mining_facility', 'maintenance_workshop',
        'airlock', 'connection', 'canteen', 'bio_dome', 'dorm', 'cabin', 'sick_bay', 'storage', 'processing_plant', 'factory', 'lab',
        'control_center', 'robotics_facility', 'bar', 'multi_dome', 'solar_panel', 'wind_turbine', 'power_collector', 'water_tank', 'mine',
        'landing_pad', 'starport', 'radio_antenna', 'anti_meteor_laser', 'lightning_rod',
    ];

    private const array PHASE_22_EVENTS = [
        'storm_started', 'storm_ended', 'lightning_strike', 'meteorite_strike', 'meteorite_intercepted',
    ];

    public function getDescription(): string
    {
        return 'Remove the unused Telescope building from the active catalogue';
    }

    public function up(Schema $schema): void
    {
        $telescopeCount = (int) $this->connection->fetchOne("SELECT COUNT(*) FROM buildings WHERE building_type = 'telescope'");
        $this->abortIf($telescopeCount > 0, 'Cannot remove Telescope while saved colonies contain Telescope buildings.');

        $this->addSql('ALTER TABLE buildings DROP CONSTRAINT chk_buildings_type');
        $activeTypes = "'".implode("', '", self::ACTIVE_BUILDING_TYPES)."'";
        $this->addSql(sprintf('ALTER TABLE buildings ADD CONSTRAINT chk_buildings_type CHECK (building_type IN (%s))', $activeTypes));

        $this->addSql('ALTER TABLE simulation_events DROP CONSTRAINT chk_simulation_events_type');
        $eventTypes = [
            'power_shortage', 'building_input_shortage', 'food_shortage', 'oxygen_shortage', 'water_shortage', 'storage_overflow', 'colonist_died',
            'stock_spoiled', ...self::PHASE_22_EVENTS,
        ];
        $allowedEvents = "'".implode("', '", $eventTypes)."'";
        $this->addSql(sprintf('ALTER TABLE simulation_events ADD CONSTRAINT chk_simulation_events_type CHECK (event_type IN (%s))', $allowedEvents));
    }

    public function down(Schema $schema): void
    {
        $events = "'".implode("', '", self::PHASE_22_EVENTS)."'";
        $eventCount = (int) $this->connection->fetchOne(sprintf('SELECT COUNT(*) FROM simulation_events WHERE event_type IN (%s)', $events));
        $this->abortIf($eventCount > 0, 'Cannot remove weather event types while history contains weather events.');

        $telescopeCount = (int) $this->connection->fetchOne("SELECT COUNT(*) FROM buildings WHERE building_type = 'telescope'");
        $this->abortIf($telescopeCount > 0, 'Cannot restore the previous building constraint while Telescope buildings exist.');

        $this->addSql('ALTER TABLE buildings DROP CONSTRAINT chk_buildings_type');
        $previousTypes = [...self::ACTIVE_BUILDING_TYPES, 'telescope'];
        $types = "'".implode("', '", $previousTypes)."'";
        $this->addSql(sprintf('ALTER TABLE buildings ADD CONSTRAINT chk_buildings_type CHECK (building_type IN (%s))', $types));

        $this->addSql('ALTER TABLE simulation_events DROP CONSTRAINT chk_simulation_events_type');
        $eventTypes = [
            'power_shortage', 'building_input_shortage', 'food_shortage', 'oxygen_shortage', 'water_shortage', 'storage_overflow', 'colonist_died', 'stock_spoiled',
        ];
        $allowedEvents = "'".implode("', '", $eventTypes)."'";
        $this->addSql(sprintf('ALTER TABLE simulation_events ADD CONSTRAINT chk_simulation_events_type CHECK (event_type IN (%s))', $allowedEvents));
    }
}
