<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Feed;

final class CsvOrgDirectoryFeed implements OrgDirectoryFeedInterface
{
    public function __construct(private readonly string $filePath)
    {
    }

    public function fetchAssignments(): iterable
    {
        if (!is_readable($this->filePath)) {
            return;
        }

        $handle = fopen($this->filePath, 'rb');
        if ($handle === false) {
            return;
        }

        $header = fgetcsv($handle, null, ',', '"', '\\');
        if ($header === false) {
            fclose($handle);

            return;
        }
        $header = array_map(static fn ($value) => strtolower(trim((string) $value)), $header);

        while (($row = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
            $data = array_combine($header, $row);
            if ($data === false) {
                continue;
            }
            yield [
                'directorate_code' => trim((string) ($data['directorate_code'] ?? '')),
                'directorate_name' => trim((string) ($data['directorate_name'] ?? '')),
                'username' => trim((string) ($data['username'] ?? '')),
                'team_name' => trim((string) ($data['team_name'] ?? '')),
                'valid_from' => trim((string) ($data['valid_from'] ?? '')),
                'valid_to' => trim((string) ($data['valid_to'] ?? '')) ?: null,
            ];
        }

        fclose($handle);
    }
}
