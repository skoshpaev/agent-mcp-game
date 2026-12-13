<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261213153000 extends AbstractMigration
{
    private const array RESOURCE_TYPES = [
        'oxygen', 'water', 'food', 'energy', 'metals', 'vegetables', 'grain', 'artificial_meat', 'starch', 'iron_ore', 'bioplastic',
        'spare_parts', 'semiconductors', 'medicinal_plants', 'medical_kits',
    ];

    public function getDescription(): string
    {
        return 'Allow all active resource types in simulation event records';
    }

    public function up(Schema $schema): void
    {
        $resources = "'".implode("', '", self::RESOURCE_TYPES)."'";
        $this->addSql('ALTER TABLE simulation_events DROP CONSTRAINT chk_simulation_events_resource');
        $this->addSql(sprintf('ALTER TABLE simulation_events ADD CONSTRAINT chk_simulation_events_resource CHECK (resource IS NULL OR resource IN (%s))', $resources));
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(true, 'Simulation event records can reference every active resource type.');
    }
}
