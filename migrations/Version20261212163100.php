<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Stores scenario-defined capacity separately from building capacity. */
final class Version20261212163100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Persist base resource capacities for building-based storage';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE resource_stocks ADD base_capacity INT DEFAULT 0 NOT NULL');
        $this->addSql('UPDATE resource_stocks SET base_capacity = capacity');
        $this->addSql('ALTER TABLE resource_stocks ALTER COLUMN base_capacity DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $expandedStocks = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM resource_stocks WHERE capacity <> base_capacity');
        $this->abortIf($expandedStocks > 0, 'Cannot remove base capacities while building storage capacity is in use.');

        $this->addSql('ALTER TABLE resource_stocks DROP base_capacity');
    }
}
