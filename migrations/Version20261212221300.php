<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261212221300 extends AbstractMigration
{
    private const array ACTIVE_BUILDING_TYPES = [
        'habitat', 'solar_array', 'battery_storage', 'oxygen_generator', 'water_extractor', 'greenhouse', 'mining_facility', 'maintenance_workshop',
        'airlock', 'connection', 'canteen', 'bio_dome', 'dorm', 'cabin', 'sick_bay', 'storage', 'processing_plant', 'factory', 'lab',
        'control_center', 'bar', 'multi_dome', 'solar_panel', 'wind_turbine', 'power_collector', 'water_tank', 'mine', 'landing_pad',
        'starport', 'radio_antenna', 'anti_meteor_laser', 'lightning_rod',
    ];

    private const array ACTIVE_RESOURCE_TYPES = [
        'oxygen', 'water', 'food', 'energy', 'metals', 'vegetables', 'grain', 'artificial_meat', 'starch', 'iron_ore', 'bioplastic',
        'spare_parts', 'semiconductors', 'medicinal_plants', 'medical_kits',
    ];

    public function getDescription(): string
    {
        return 'Remove retired manufacturing resources and their associated facility';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE colonists SET profession = 'engineer' WHERE profession = 'roboticist'");
        $this->addSql("UPDATE colonists SET profile = 'Patient engineer who builds dependable machinery and documents every repair.', backstory = 'Noah maintained cargo vehicles in Antarctic field camps and joined to keep the colony equipment reliable.' WHERE colonist_key = 'noah-patel' AND profile = 'Patient roboticist who builds dependable machines and documents every repair.'");
        $this->addSql("UPDATE colonists SET profile = 'Creative engineer who can improvise repairs when standard parts are unavailable.', backstory = 'Mira maintained mining equipment for a lunar test site and enjoys solving mechanical problems under pressure.' WHERE colonist_key = 'mira-sato' AND profile = 'Creative roboticist who can improvise repairs when standard parts are unavailable.'");
        $this->addSql("DELETE FROM buildings WHERE building_type = 'robotics_facility'");
        $this->addSql("DELETE FROM resource_stocks WHERE resource_type IN ('weapons', 'robots')");

        $this->addSql('ALTER TABLE colonists DROP CONSTRAINT chk_colonists_profession');
        $this->addSql("ALTER TABLE colonists ADD CONSTRAINT chk_colonists_profession CHECK (profession IN ('worker', 'biologist', 'engineer', 'medic', 'guard'))");

        $this->addSql('ALTER TABLE buildings DROP CONSTRAINT chk_buildings_type');
        $buildingTypes = "'".implode("', '", self::ACTIVE_BUILDING_TYPES)."'";
        $this->addSql(sprintf('ALTER TABLE buildings ADD CONSTRAINT chk_buildings_type CHECK (building_type IN (%s))', $buildingTypes));

        $this->addSql('ALTER TABLE resource_stocks DROP CONSTRAINT chk_resource_stocks_type');
        $resourceTypes = "'".implode("', '", self::ACTIVE_RESOURCE_TYPES)."'";
        $this->addSql(sprintf('ALTER TABLE resource_stocks ADD CONSTRAINT chk_resource_stocks_type CHECK (resource_type IN (%s))', $resourceTypes));
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(true, 'Removed colony inventory, building records, and profession data cannot be reconstructed safely.');
    }
}
