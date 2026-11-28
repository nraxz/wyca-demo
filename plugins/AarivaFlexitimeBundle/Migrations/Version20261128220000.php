<?php

declare(strict_types=1);

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace AarivaFlexitimeBundle\Migrations;

use App\Doctrine\AbstractMigration;
use Doctrine\DBAL\Schema\Schema;

/**
 * In-app notifications for flexi leave requests.
 * Production-safe: skips when the table already exists.
 */
final class Version20261128220000 extends AbstractMigration
{
    private const TABLE = 'kimai2_ext_aariva_flexi_leave_notification';

    public function getDescription(): string
    {
        return 'Aariva Flexitime: in-app notifications for flexi leave';
    }

    public function up(Schema $schema): void
    {
        if ($this->tableExists(self::TABLE)) {
            $this->write(\sprintf('Table %s already exists — skipping.', self::TABLE));
            $this->preventEmptyMigrationWarning();

            return;
        }

        if (!$this->tableExists('kimai2_users')) {
            $this->abortIf(true, 'Required table kimai2_users is missing.');
        }

        $this->addSql('CREATE TABLE kimai2_ext_aariva_flexi_leave_notification (
            id INT AUTO_INCREMENT NOT NULL,
            user_id INT NOT NULL,
            leave_id INT DEFAULT NULL,
            type VARCHAR(32) NOT NULL,
            message VARCHAR(500) NOT NULL,
            url VARCHAR(500) DEFAULT NULL,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            read_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            INDEX IDX_AARIVA_FLEXI_LEAVE_NOTIF_USER (user_id),
            INDEX IDX_AARIVA_FLEXI_LEAVE_NOTIF_LEAVE (leave_id),
            INDEX IDX_AARIVA_FLEXI_LEAVE_NOTIF_USER_READ (user_id, read_at),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('ALTER TABLE kimai2_ext_aariva_flexi_leave_notification ADD CONSTRAINT FK_AARIVA_FLEXI_LEAVE_NOTIF_USER FOREIGN KEY (user_id) REFERENCES kimai2_users (id) ON DELETE CASCADE');

        if ($this->tableExists('kimai2_ext_aariva_flexi_leave')) {
            $this->addSql('ALTER TABLE kimai2_ext_aariva_flexi_leave_notification ADD CONSTRAINT FK_AARIVA_FLEXI_LEAVE_NOTIF_LEAVE FOREIGN KEY (leave_id) REFERENCES kimai2_ext_aariva_flexi_leave (id) ON DELETE CASCADE');
        }
    }

    public function down(Schema $schema): void
    {
        if (!$this->tableExists(self::TABLE)) {
            $this->preventEmptyMigrationWarning();

            return;
        }

        $this->connection->executeStatement('ALTER TABLE kimai2_ext_aariva_flexi_leave_notification DROP FOREIGN KEY FK_AARIVA_FLEXI_LEAVE_NOTIF_USER');
        try {
            $this->connection->executeStatement('ALTER TABLE kimai2_ext_aariva_flexi_leave_notification DROP FOREIGN KEY FK_AARIVA_FLEXI_LEAVE_NOTIF_LEAVE');
        } catch (\Throwable) {
            // FK may not exist if leave table was missing at create time
        }
        $this->connection->executeStatement('DROP TABLE kimai2_ext_aariva_flexi_leave_notification');
        $this->preventEmptyMigrationWarning();
    }

    private function tableExists(string $table): bool
    {
        return $this->connection->createSchemaManager()->tablesExist([$table]);
    }
}
