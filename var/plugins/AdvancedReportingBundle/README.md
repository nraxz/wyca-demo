# Advanced Reporting Bundle

Advanced organisational reporting for Kimai: capacity and demand, activity breakdown, project vs BAU, finance capitalisation, and adoption/data quality. Shown on the Reporting hub under **Advanced Reporting**. Plugin description: Advanced Reporting (by Aariva).

**Fully portable:** drop into `var/plugins/AdvancedReportingBundle` on stock Kimai — no core patches. The plugin overrides the reporting hub template via Twig path prepend and registers reports through `ReportingEvent`.

## Reports

| Report | Permission | Route |
| --- | --- | --- |
| Capacity and Demand | `aariva_report_capacity` | `/en/reporting/advanced/capacity` |
| Activity Breakdown | `aariva_report_activity` | `/en/reporting/advanced/activity` |
| Project vs BAU | `aariva_report_project_bau` | `/en/reporting/advanced/project-bau` |
| Finance and Capitalisation | `aariva_report_finance` | `/en/reporting/advanced/finance` |
| Adoption and Data Quality | `aariva_report_adoption` | `/en/reporting/advanced/adoption` |

Default grants: `ROLE_TEAMLEAD`, `ROLE_ADMIN`, `ROLE_SUPER_ADMIN` (via `AARIVA_REPORTING` set). Admin-only: `aariva_reporting_admin`.

## Install

```bash
# Plugin already in var/plugins/AdvancedReportingBundle
composer dump-autoload
bin/console cache:clear
bin/console kimai:bundle:advancedreporting:install
bin/console advanced:reporting:backfill-meta
```

Docker:

```bash
docker compose exec kimai bin/console kimai:bundle:advancedreporting:install
docker compose exec kimai bin/console advanced:reporting:backfill-meta
```

## Org hierarchy import (Ci Anywhere seam)

CSV columns: `directorate_code,directorate_name,username,team_name,valid_from,valid_to`

```bash
bin/console advanced:reporting:import-org /path/to/org.csv
```

## Project meta fields

Defined on every project edit form:

- `aariva_work_type` — `project` \| `bau` (fallback: project name starts with `BAU`)
- `aariva_capitalisable` — yes/no
- `aariva_cost_centre` — text
- `aariva_pims_code` — text

## Feed interfaces (P3)

- `Feed\OrgDirectoryFeedInterface` — HR / Ci Anywhere
- `Feed\ProjectPortfolioFeedInterface` — PIMS+
- `Feed\CsvOrgDirectoryFeed` — CSV adapter for org assignments
