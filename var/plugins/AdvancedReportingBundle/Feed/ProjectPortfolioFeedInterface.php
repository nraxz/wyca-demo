<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Feed;

/**
 * Integration seam for PIMS+ (or equivalent portfolio) feeds.
 */
interface ProjectPortfolioFeedInterface
{
    /**
     * @return iterable<array{
     *   pims_code: string,
     *   project_name: string,
     *   work_type: string,
     *   capitalisable?: bool,
     *   cost_centre?: string,
     *   planned_seconds?: int,
     *   period_start?: string,
     *   period_end?: string
     * }>
     */
    public function fetchProjects(): iterable;
}
