<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Allows the Planetbase building identifiers while keeping unfinished types unavailable. */
final class Version20261211111600 extends AbstractMigration
{
    private const PROTOTYPE_TYPES = [
        'habitat',
        'solar_array',
        'battery_storage',
        'oxygen_generator',
        'water_extractor',
        'greenhouse',
        'mining_facility',
        'maintenance_workshop',
    ];

    private const PLANETBASE_TYPES = [
        'airlock',
        'connection',
        'oxygen_generator',
        'canteen',
        'bio_dome',
        'dorm',
        'cabin',
        'sick_bay',
        'storage',
        'processing_plant',
        'factory',
        'lab',
        'control_center',
        'robotics_facility',
        'bar',
        'multi_dome',
        'solar_panel',
        'wind_turbine',
        'power_collector',
        'water_extractor',
        'water_tank',
        'mine',
        'landing_pad',
        'starport',
        'radio_antenna',
        'telescope',
        'anti_meteor_laser',
        'lightning_rod',
    ];

    public function getDescription(): string
    {
        return 'Allow Planetbase building identifiers in persisted building state';
    }

    public function up(Schema $schema): void
    {
        $allowedTypes = array_values(array_unique([...self::PROTOTYPE_TYPES, ...self::PLANETBASE_TYPES]));
        $types = "'".implode("', '", $allowedTypes)."'";

        $this->addSql('ALTER TABLE buildings DROP CONSTRAINT chk_buildings_type');
        $this->addSql(sprintf('ALTER TABLE buildings ADD CONSTRAINT chk_buildings_type CHECK (building_type IN (%s))', $types));
    }

    public function down(Schema $schema): void
    {
        $types = "'".implode("', '", self::PROTOTYPE_TYPES)."'";
        $unsupportedCount = (int) $this->connection->fetchOne(sprintf('SELECT COUNT(*) FROM buildings WHERE building_type NOT IN (%s)', $types));
        $this->abortIf($unsupportedCount > 0, 'Cannot remove Planetbase building identifiers while matching building records still exist.');

        $this->addSql('ALTER TABLE buildings DROP CONSTRAINT chk_buildings_type');
        $this->addSql(sprintf('ALTER TABLE buildings ADD CONSTRAINT chk_buildings_type CHECK (building_type IN (%s))', $types));
    }
}
