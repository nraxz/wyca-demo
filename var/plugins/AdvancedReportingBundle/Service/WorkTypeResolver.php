<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Service;

use App\Entity\Project;

final class WorkTypeResolver
{
    public const META_WORK_TYPE = 'aariva_work_type';
    public const META_CAPITALISABLE = 'aariva_capitalisable';
    public const META_COST_CENTRE = 'aariva_cost_centre';
    public const META_PIMS_CODE = 'aariva_pims_code';
    public const TYPE_PROJECT = 'project';
    public const TYPE_BAU = 'bau';

    public function __construct(private readonly string $bauNamePrefix)
    {
    }

    public function resolve(Project $project): string
    {
        $meta = $project->getMetaField(self::META_WORK_TYPE);
        if ($meta !== null) {
            $value = strtolower(trim((string) $meta->getValue()));
            if ($value === self::TYPE_BAU || $value === self::TYPE_PROJECT) {
                return $value;
            }
        }

        $name = trim($project->getName() ?? '');
        $prefix = trim($this->bauNamePrefix);
        if ($prefix !== '' && strncasecmp($name, $prefix, \strlen($prefix)) === 0) {
            return self::TYPE_BAU;
        }

        return self::TYPE_PROJECT;
    }

    public function isBau(Project $project): bool
    {
        return $this->resolve($project) === self::TYPE_BAU;
    }

    public function isCapitalisable(Project $project): bool
    {
        $meta = $project->getMetaField(self::META_CAPITALISABLE);
        if ($meta === null) {
            return false;
        }

        $value = $meta->getValue();

        return $value === true || $value === 1 || $value === '1';
    }

    public function getCostCentre(Project $project): string
    {
        $meta = $project->getMetaField(self::META_COST_CENTRE);
        if ($meta === null || $meta->getValue() === null || $meta->getValue() === '') {
            return '';
        }

        return (string) $meta->getValue();
    }
}
