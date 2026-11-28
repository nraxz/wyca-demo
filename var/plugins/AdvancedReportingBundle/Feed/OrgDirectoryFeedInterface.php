<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Feed;

/**
 * Integration seam for Ci Anywhere (or equivalent HR directory) feeds.
 * CSV import is the v1 implementation; HTTP adapters can implement this later.
 */
interface OrgDirectoryFeedInterface
{
    /**
     * @return iterable<array{
     *   directorate_code: string,
     *   directorate_name: string,
     *   username: string,
     *   team_name?: string,
     *   valid_from: string,
     *   valid_to?: string|null
     * }>
     */
    public function fetchAssignments(): iterable;
}
