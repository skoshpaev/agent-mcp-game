<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261213180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store fresh ration ingredients in grams and migrate saved mission recipes';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE resource_stocks SET quantity = quantity * 1000, capacity = capacity * 1000, production_per_tick = production_per_tick * 1000, consumption_per_tick = consumption_per_tick * 1000 WHERE resource_type IN ('vegetables', 'grain', 'artificial_meat')");

        foreach (['vegetables', 'grain', 'artificial_meat'] as $resource) {
            foreach (['quantity', 'capacity'] as $field) {
                $path = sprintf('{%s,%s}', $resource, $field);
                $this->addSql(sprintf(
                    "UPDATE turn_snapshots SET resources = jsonb_set(resources::jsonb, '%s', to_jsonb((resources::jsonb #>> '%s')::bigint * 1000))::json WHERE resources::jsonb #> '%s' IS NOT NULL",
                    $path,
                    $path,
                    $path,
                ));
            }
        }

        $this->addSql("UPDATE worlds SET game_settings = jsonb_set(game_settings::jsonb, '{recipes,greenhouse,outputs}', (game_settings::jsonb #> '{recipes,greenhouse,outputs}') - 'food')::json WHERE game_settings::jsonb #> '{recipes,greenhouse,outputs}' IS NOT NULL");
        $this->addSql("UPDATE worlds SET game_settings = jsonb_set(game_settings::jsonb, '{recipes,bio_dome,outputs}', (game_settings::jsonb #> '{recipes,bio_dome,outputs}') - 'food')::json WHERE game_settings::jsonb #> '{recipes,bio_dome,outputs}' IS NOT NULL");

        foreach ([
            ['bio_dome', 'vegetables'],
            ['bio_dome', 'grain'],
            ['lab', 'artificial_meat'],
        ] as [$building, $resource]) {
            $path = sprintf('{recipes,%s,outputs,%s}', $building, $resource);
            $this->addSql(sprintf(
                "UPDATE worlds SET game_settings = jsonb_set(game_settings::jsonb, '%s', to_jsonb((game_settings::jsonb #>> '%s')::bigint * 1000))::json WHERE game_settings::jsonb #> '%s' IS NOT NULL",
                $path,
                $path,
                $path,
            ));
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE resource_stocks SET quantity = quantity / 1000, capacity = capacity / 1000, production_per_tick = production_per_tick / 1000, consumption_per_tick = consumption_per_tick / 1000 WHERE resource_type IN ('vegetables', 'grain', 'artificial_meat')");

        foreach (['vegetables', 'grain', 'artificial_meat'] as $resource) {
            foreach (['quantity', 'capacity'] as $field) {
                $path = sprintf('{%s,%s}', $resource, $field);
                $this->addSql(sprintf(
                    "UPDATE turn_snapshots SET resources = jsonb_set(resources::jsonb, '%s', to_jsonb((resources::jsonb #>> '%s')::bigint / 1000))::json WHERE resources::jsonb #> '%s' IS NOT NULL",
                    $path,
                    $path,
                    $path,
                ));
            }
        }

        foreach ([
            ['bio_dome', 'vegetables'],
            ['bio_dome', 'grain'],
            ['lab', 'artificial_meat'],
        ] as [$building, $resource]) {
            $path = sprintf('{recipes,%s,outputs,%s}', $building, $resource);
            $this->addSql(sprintf(
                "UPDATE worlds SET game_settings = jsonb_set(game_settings::jsonb, '%s', to_jsonb((game_settings::jsonb #>> '%s')::bigint / 1000))::json WHERE game_settings::jsonb #> '%s' IS NOT NULL",
                $path,
                $path,
                $path,
            ));
        }

        $this->addSql("UPDATE worlds SET game_settings = jsonb_set(game_settings::jsonb, '{recipes,greenhouse,outputs}', (game_settings::jsonb #> '{recipes,greenhouse,outputs}') || '{\"food\":150}'::jsonb)::json WHERE game_settings::jsonb #> '{recipes,greenhouse,outputs}' IS NOT NULL");
        $this->addSql("UPDATE worlds SET game_settings = jsonb_set(game_settings::jsonb, '{recipes,bio_dome,outputs}', (game_settings::jsonb #> '{recipes,bio_dome,outputs}') || '{\"food\":150}'::jsonb)::json WHERE game_settings::jsonb #> '{recipes,bio_dome,outputs}' IS NOT NULL");
    }
}
