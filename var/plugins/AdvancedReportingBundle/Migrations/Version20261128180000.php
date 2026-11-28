<?php

declare(strict_types=1);

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace AdvancedReportingBundle\Migrations;

use App\Doctrine\AbstractMigration;
use Doctrine\DBAL\Schema\Schema;

final class Version20261128180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Aariva reporting: directorates, org assignment history, planned effort';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE kimai2_ext_aariva_directorate (id INT AUTO_INCREMENT NOT NULL, parent_id INT DEFAULT NULL, code VARCHAR(64) NOT NULL, name VARCHAR(255) NOT NULL, active TINYINT(1) DEFAULT 1 NOT NULL, UNIQUE INDEX UNIQ_AARIVA_DIR_CODE (code), INDEX IDX_AARIVA_DIR_PARENT (parent_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE kimai2_ext_aariva_org_assignment (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, directorate_id INT DEFAULT NULL, team_id INT DEFAULT NULL, manager_id INT DEFAULT NULL, valid_from DATE NOT NULL, valid_to DATE DEFAULT NULL, INDEX IDX_AARIVA_ORG_USER (user_id), INDEX IDX_AARIVA_ORG_DIR (directorate_id), INDEX IDX_AARIVA_ORG_TEAM (team_id), INDEX IDX_AARIVA_ORG_MGR (manager_id), INDEX IDX_AARIVA_ORG_VALID (valid_from, valid_to), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE kimai2_ext_aariva_planned_effort (id INT AUTO_INCREMENT NOT NULL, project_id INT NOT NULL, period_start DATE NOT NULL, period_end DATE NOT NULL, planned_seconds INT NOT NULL, INDEX IDX_AARIVA_PLANNED_PROJECT (project_id), INDEX IDX_AARIVA_PLANNED_PERIOD (period_start, period_end), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE kimai2_ext_aariva_directorate ADD CONSTRAINT FK_AARIVA_DIR_PARENT FOREIGN KEY (parent_id) REFERENCES kimai2_ext_aariva_directorate (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE kimai2_ext_aariva_org_assignment ADD CONSTRAINT FK_AARIVA_ORG_USER FOREIGN KEY (user_id) REFERENCES kimai2_users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE kimai2_ext_aariva_org_assignment ADD CONSTRAINT FK_AARIVA_ORG_DIR FOREIGN KEY (directorate_id) REFERENCES kimai2_ext_aariva_directorate (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE kimai2_ext_aariva_org_assignment ADD CONSTRAINT FK_AARIVA_ORG_TEAM FOREIGN KEY (team_id) REFERENCES kimai2_teams (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE kimai2_ext_aariva_org_assignment ADD CONSTRAINT FK_AARIVA_ORG_MGR FOREIGN KEY (manager_id) REFERENCES kimai2_users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE kimai2_ext_aariva_planned_effort ADD CONSTRAINT FK_AARIVA_PLANNED_PROJECT FOREIGN KEY (project_id) REFERENCES kimai2_projects (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE kimai2_ext_aariva_org_assignment DROP FOREIGN KEY FK_AARIVA_ORG_DIR');
        $this->addSql('ALTER TABLE kimai2_ext_aariva_directorate DROP FOREIGN KEY FK_AARIVA_DIR_PARENT');
        $this->addSql('ALTER TABLE kimai2_ext_aariva_org_assignment DROP FOREIGN KEY FK_AARIVA_ORG_USER');
        $this->addSql('ALTER TABLE kimai2_ext_aariva_org_assignment DROP FOREIGN KEY FK_AARIVA_ORG_TEAM');
        $this->addSql('ALTER TABLE kimai2_ext_aariva_org_assignment DROP FOREIGN KEY FK_AARIVA_ORG_MGR');
        $this->addSql('ALTER TABLE kimai2_ext_aariva_planned_effort DROP FOREIGN KEY FK_AARIVA_PLANNED_PROJECT');
        $this->addSql('DROP TABLE kimai2_ext_aariva_planned_effort');
        $this->addSql('DROP TABLE kimai2_ext_aariva_org_assignment');
        $this->addSql('DROP TABLE kimai2_ext_aariva_directorate');
    }
}
