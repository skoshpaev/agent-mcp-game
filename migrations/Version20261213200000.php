<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261213200000 extends AbstractMigration
{
    private const array ACTIVE_RESOURCE_TYPES = [
        'oxygen', 'water', 'food', 'energy', 'metals', 'vegetables', 'grain', 'artificial_meat', 'starch', 'iron_ore', 'bioplastic',
        'spare_parts', 'medicinal_plants', 'medical_kits',
    ];

    public function getDescription(): string
    {
        return 'Remove semiconductors from colony stocks, saved settings, turn results, history, and resource constraints';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("DELETE FROM simulation_events WHERE resource = 'semiconductors'");
        $this->addSql("DELETE FROM resource_stocks WHERE resource_type = 'semiconductors'");
        $this->addSql("UPDATE turn_snapshots SET resources = (resources::jsonb - 'semiconductors')::json WHERE jsonb_exists(resources::jsonb, 'semiconductors')");
        $this->addSql("UPDATE turn_commands SET result = (result::jsonb #- '{resources,semiconductors}')::json WHERE jsonb_exists(result::jsonb #> '{resources}', 'semiconductors')");
        $this->addSql("UPDATE worlds SET game_settings = (game_settings::jsonb #- '{recipes,factory,outputs,semiconductors}')::json WHERE jsonb_exists(game_settings::jsonb #> '{recipes,factory,outputs}', 'semiconductors')");

        $resourceTypes = "'".implode("', '", self::ACTIVE_RESOURCE_TYPES)."'";

        $this->addSql('ALTER TABLE resource_stocks DROP CONSTRAINT chk_resource_stocks_type');
        $this->addSql(sprintf('ALTER TABLE resource_stocks ADD CONSTRAINT chk_resource_stocks_type CHECK (resource_type IN (%s))', $resourceTypes));
        $this->addSql('ALTER TABLE simulation_events DROP CONSTRAINT chk_simulation_events_resource');
        $this->addSql(sprintf('ALTER TABLE simulation_events ADD CONSTRAINT chk_simulation_events_resource CHECK (resource IS NULL OR resource IN (%s))', $resourceTypes));
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(true, 'Removed stock, event, snapshot, turn-result, and mission-settings data cannot be reconstructed safely.');
    }
}
