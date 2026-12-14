<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261213210000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Make Mining Facility produce iron ore instead of refined metal';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            UPDATE worlds
            SET game_settings = jsonb_set(
                game_settings::jsonb,
                '{recipes,mining_facility,outputs}',
                (
                    ((game_settings::jsonb #> '{recipes,mining_facility,outputs}') - 'metals')
                    || jsonb_build_object(
                        'iron_ore', COALESCE(
                            (game_settings::jsonb #>> '{recipes,mining_facility,outputs,iron_ore}')::integer,
                            (game_settings::jsonb #>> '{recipes,mining_facility,outputs,metals}')::integer
                        )
                    )
                )::jsonb
            )::json
            WHERE jsonb_exists(game_settings::jsonb #> '{recipes,mining_facility,outputs}', 'metals')
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            UPDATE worlds
            SET game_settings = jsonb_set(
                game_settings::jsonb,
                '{recipes,mining_facility,outputs}',
                (
                    ((game_settings::jsonb #> '{recipes,mining_facility,outputs}') - 'iron_ore')
                    || jsonb_build_object(
                        'metals', COALESCE(
                            (game_settings::jsonb #>> '{recipes,mining_facility,outputs,metals}')::integer,
                            (game_settings::jsonb #>> '{recipes,mining_facility,outputs,iron_ore}')::integer
                        )
                    )
                )::jsonb
            )::json
            WHERE jsonb_exists(game_settings::jsonb #> '{recipes,mining_facility,outputs}', 'iron_ore')
            SQL);
    }
}
