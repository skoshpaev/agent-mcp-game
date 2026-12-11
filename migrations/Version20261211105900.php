<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Adds the Planetbase-inspired raw material and manufactured resource types. */
final class Version20261211105900 extends AbstractMigration
{
    private const NEW_TYPES = [
        'vegetables',
        'grain',
        'artificial_meat',
        'starch',
        'iron_ore',
        'bioplastic',
        'spare_parts',
        'semiconductors',
        'weapons',
        'medicinal_plants',
        'medical_kits',
        'robots',
    ];

    public function getDescription(): string
    {
        return 'Add Planetbase-inspired resource stocks to every colony';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE resource_stocks DROP CONSTRAINT chk_resource_stocks_type');
        $this->addSql("ALTER TABLE resource_stocks ADD CONSTRAINT chk_resource_stocks_type CHECK (resource_type IN ('oxygen', 'water', 'food', 'energy', 'metals', 'vegetables', 'grain', 'artificial_meat', 'starch', 'iron_ore', 'bioplastic', 'spare_parts', 'semiconductors', 'weapons', 'medicinal_plants', 'medical_kits', 'robots'))");
        $this->addSql(<<<'SQL'
            INSERT INTO resource_stocks (resource_type, quantity, capacity, production_per_tick, consumption_per_tick, colony_id)
            SELECT resource_types.resource_type, 0, 5000, 0, 0, colony.id
            FROM colonies AS colony
            CROSS JOIN (VALUES
                ('vegetables'),
                ('grain'),
                ('artificial_meat'),
                ('starch'),
                ('iron_ore'),
                ('bioplastic'),
                ('spare_parts'),
                ('semiconductors'),
                ('weapons'),
                ('medicinal_plants'),
                ('medical_kits'),
                ('robots')
            ) AS resource_types(resource_type)
            SQL);
    }

    public function down(Schema $schema): void
    {
        $types = "'".implode("', '", self::NEW_TYPES)."'";
        $this->addSql(sprintf('DELETE FROM resource_stocks WHERE resource_type IN (%s)', $types));
        $this->addSql('ALTER TABLE resource_stocks DROP CONSTRAINT chk_resource_stocks_type');
        $this->addSql("ALTER TABLE resource_stocks ADD CONSTRAINT chk_resource_stocks_type CHECK (resource_type IN ('oxygen', 'water', 'food', 'energy', 'metals'))");
    }
}
