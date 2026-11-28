<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\DependencyInjection;

use App\Plugin\AbstractPluginExtension;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

final class AarivaFlexitimeExtension extends AbstractPluginExtension implements PrependExtensionInterface
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');
    }

    public function prepend(ContainerBuilder $container): void
    {
        $userPerms = [
            'aariva_flexitime',
            'aariva_flexitime_leave',
        ];
        $teamleadPerms = array_merge($userPerms, [
            'aariva_flexitime_leave_approve',
            'aariva_flexitime_approve',
        ]);
        $adminPerms = array_merge($teamleadPerms, [
            'aariva_flexitime_booking',
            'aariva_flexitime_unlock',
        ]);

        $container->prependExtensionConfig('kimai', [
            'permissions' => [
                'sets' => [
                    'AARIVA_FLEXITIME' => $adminPerms,
                ],
                'roles' => [
                    'ROLE_USER' => $userPerms,
                    'ROLE_TEAMLEAD' => $teamleadPerms,
                    'ROLE_ADMIN' => $adminPerms,
                    'ROLE_SUPER_ADMIN' => $adminPerms,
                ],
            ],
        ]);

        $container->prependExtensionConfig('doctrine', [
            'orm' => [
                'entity_managers' => [
                    'default' => [
                        'mappings' => [
                            'AarivaFlexitimeBundle' => [
                                'type' => 'attribute',
                                'dir' => '%kernel.project_dir%/var/plugins/AarivaFlexitimeBundle/Entity',
                                'prefix' => 'KimaiPlugin\\AarivaFlexitimeBundle\\Entity',
                                'alias' => 'AarivaFlexitime',
                                'is_bundle' => false,
                            ],
                        ],
                    ],
                ],
            ],
        ]);
    }
}
