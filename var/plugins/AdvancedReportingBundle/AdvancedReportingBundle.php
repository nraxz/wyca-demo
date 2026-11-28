<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle;

use App\Plugin\PluginInterface;
use KimaiPlugin\AdvancedReportingBundle\DependencyInjection\Compiler\TwigPathCompilerPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class AdvancedReportingBundle extends Bundle implements PluginInterface
{
    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new TwigPathCompilerPass());
    }
}
