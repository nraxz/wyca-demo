<?php

declare(strict_types=1);

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace AarivaFlexitimeBundle\Migrations;

use App\Doctrine\AbstractMigration;
use Doctrine\DBAL\Schema\Schema;

/**
 * Adds leave reason code for flexi leave requests.
 * Production-safe: skips when the column already exists.
 */
final class Version20261128210000 extends AbstractMigration
{
    private const TABLE = 'kimai2_ext_aariva_flexi_leave';
    private const COLUMN = 'reason';

    public function getDescription(): string
    {
        return 'Aariva Flexitime: reason dropdown on flexi leave requests';
    }

    public function up(Schema $schema): void
    {
        if (!$this->tableExists(self::TABLE)) {
            $this->abortIf(true, 'Required table ' . self::TABLE . ' is missing. Run earlier Flexitime migrations first.');
        }

        if ($this->columnExists(self::TABLE, self::COLUMN)) {
            $this->write(\sprintf('Column %s.%s already exists — skipping.', self::TABLE, self::COLUMN));
            $this->preventEmptyMigrationWarning();

            return;
        }

        $this->addSql('ALTER TABLE kimai2_ext_aariva_flexi_leave ADD reason VARCHAR(64) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        if (!$this->tableExists(self::TABLE) || !$this->columnExists(self::TABLE, self::COLUMN)) {
            $this->preventEmptyMigrationWarning();

            return;
        }

        $this->addSql('ALTER TABLE kimai2_ext_aariva_flexi_leave DROP COLUMN reason');
    }

    private function tableExists(string $table): bool
    {
        return $this->connection->createSchemaManager()->tablesExist([$table]);
    }

    private function columnExists(string $table, string $column): bool
    {
        $columns = $this->connection->createSchemaManager()->listTableColumns($table);
        foreach ($columns as $col) {
            if (strcasecmp($col->getName(), $column) === 0) {
                return true;
            }
        }

        return false;
    }
}
