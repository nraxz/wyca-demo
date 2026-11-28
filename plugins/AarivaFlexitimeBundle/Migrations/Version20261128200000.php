<?php

declare(strict_types=1);

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace AarivaFlexitimeBundle\Migrations;

use App\Doctrine\AbstractMigration;
use Doctrine\DBAL\Schema\Schema;

final class Version20261128200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Aariva Flexitime: manual bookings and flexi leave tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE kimai2_ext_aariva_flexi_booking (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, created_by_id INT DEFAULT NULL, booking_date DATE NOT NULL, duration INT NOT NULL, comment VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_AARIVA_FLEXI_BOOKING_USER_DATE (user_id, booking_date), INDEX IDX_AARIVA_FLEXI_BOOKING_CREATED_BY (created_by_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE kimai2_ext_aariva_flexi_leave (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, approved_by_id INT DEFAULT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL, duration INT DEFAULT 0 NOT NULL, status VARCHAR(20) NOT NULL, comment VARCHAR(255) DEFAULT NULL, rejection_comment VARCHAR(255) DEFAULT NULL, decided_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_AARIVA_FLEXI_LEAVE_USER_RANGE (user_id, start_date, end_date), INDEX IDX_AARIVA_FLEXI_LEAVE_APPROVER (approved_by_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE kimai2_ext_aariva_flexi_booking ADD CONSTRAINT FK_AARIVA_FLEXI_BOOKING_USER FOREIGN KEY (user_id) REFERENCES kimai2_users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE kimai2_ext_aariva_flexi_booking ADD CONSTRAINT FK_AARIVA_FLEXI_BOOKING_CREATED_BY FOREIGN KEY (created_by_id) REFERENCES kimai2_users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE kimai2_ext_aariva_flexi_leave ADD CONSTRAINT FK_AARIVA_FLEXI_LEAVE_USER FOREIGN KEY (user_id) REFERENCES kimai2_users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE kimai2_ext_aariva_flexi_leave ADD CONSTRAINT FK_AARIVA_FLEXI_LEAVE_APPROVER FOREIGN KEY (approved_by_id) REFERENCES kimai2_users (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE kimai2_ext_aariva_flexi_booking DROP FOREIGN KEY FK_AARIVA_FLEXI_BOOKING_USER');
        $this->addSql('ALTER TABLE kimai2_ext_aariva_flexi_booking DROP FOREIGN KEY FK_AARIVA_FLEXI_BOOKING_CREATED_BY');
        $this->addSql('ALTER TABLE kimai2_ext_aariva_flexi_leave DROP FOREIGN KEY FK_AARIVA_FLEXI_LEAVE_USER');
        $this->addSql('ALTER TABLE kimai2_ext_aariva_flexi_leave DROP FOREIGN KEY FK_AARIVA_FLEXI_LEAVE_APPROVER');
        $this->addSql('DROP TABLE kimai2_ext_aariva_flexi_booking');
        $this->addSql('DROP TABLE kimai2_ext_aariva_flexi_leave');
    }
}
