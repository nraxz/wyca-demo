<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\Command;

use App\Command\AbstractBundleInstallerCommand;

class InstallCommand extends AbstractBundleInstallerCommand
{
    protected function getBundleCommandNamePart(): string
    {
        return 'aarivaflexitime';
    }

    protected function getMigrationConfigFilename(): ?string
    {
        return __DIR__ . '/../Migrations/doctrine_migrations.yaml';
    }
}
