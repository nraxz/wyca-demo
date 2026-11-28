<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('advanced_reporting');
        $root = $treeBuilder->getRootNode();

        $root
            ->children()
                ->scalarNode('bau_name_prefix')
                    ->defaultValue('BAU')
                    ->info('Fallback project name prefix used when aariva_work_type meta is missing')
                ->end()
                ->integerNode('default_daily_capacity_seconds')
                    ->defaultValue(28800)
                    ->info('Fallback capacity per weekday when user work hours are not set (8h)')
                ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}
