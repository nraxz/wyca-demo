<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\DependencyInjection;

use App\Plugin\AbstractPluginExtension;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

final class AdvancedReportingExtension extends AbstractPluginExtension implements PrependExtensionInterface
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $this->registerBundleConfiguration($container, $config);

        $container->setParameter('advanced_reporting.bau_name_prefix', $config['bau_name_prefix']);
        $container->setParameter('advanced_reporting.default_daily_capacity_seconds', $config['default_daily_capacity_seconds']);

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');
    }

    public function prepend(ContainerBuilder $container): void
    {
        $reportPermissions = [
            'aariva_report_capacity',
            'aariva_report_activity',
            'aariva_report_project_bau',
            'aariva_report_finance',
            'aariva_report_adoption',
        ];

        $container->prependExtensionConfig('kimai', [
            'permissions' => [
                'sets' => [
                    'AARIVA_REPORTING' => $reportPermissions,
                ],
                'roles' => [
                    'ROLE_TEAMLEAD' => $reportPermissions,
                    'ROLE_ADMIN' => array_merge($reportPermissions, ['aariva_reporting_admin']),
                    'ROLE_SUPER_ADMIN' => array_merge($reportPermissions, ['aariva_reporting_admin']),
                ],
            ],
        ]);
    }
}
