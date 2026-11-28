<?php

declare(strict_types=1);

/*
 * This file is part of the Kimai time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace ApprovalBundle\Migrations;

use App\Doctrine\AbstractMigration;
use Doctrine\DBAL\Schema\Schema;

final class Version20261128150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'In-app approval notifications for submitter and teamlead only';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE kimai2_ext_approval_notification (
            id INT AUTO_INCREMENT NOT NULL,
            user_id INT NOT NULL,
            approval_id INT DEFAULT NULL,
            type VARCHAR(32) NOT NULL,
            message VARCHAR(500) NOT NULL,
            url VARCHAR(500) DEFAULT NULL,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            read_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            INDEX IDX_APPROVAL_NOTIF_USER (user_id),
            INDEX IDX_APPROVAL_NOTIF_APPROVAL (approval_id),
            INDEX IDX_APPROVAL_NOTIF_USER_READ (user_id, read_at),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('ALTER TABLE kimai2_ext_approval_notification ADD CONSTRAINT FK_APPROVAL_NOTIF_USER FOREIGN KEY (user_id) REFERENCES kimai2_users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE kimai2_ext_approval_notification ADD CONSTRAINT FK_APPROVAL_NOTIF_APPROVAL FOREIGN KEY (approval_id) REFERENCES kimai2_ext_approval (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE kimai2_ext_approval_notification DROP FOREIGN KEY FK_APPROVAL_NOTIF_USER');
        $this->addSql('ALTER TABLE kimai2_ext_approval_notification DROP FOREIGN KEY FK_APPROVAL_NOTIF_APPROVAL');
        $this->addSql('DROP TABLE kimai2_ext_approval_notification');
    }
}
