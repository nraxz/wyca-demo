<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Command;

use App\Command\AbstractBundleInstallerCommand;

class InstallCommand extends AbstractBundleInstallerCommand
{
    protected function getBundleCommandNamePart(): string
    {
        return 'advancedreporting';
    }

    protected function getMigrationConfigFilename(): ?string
    {
        return __DIR__ . '/../Migrations/doctrine_migrations.yaml';
    }
}
