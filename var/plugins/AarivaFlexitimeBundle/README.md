# Aariva Flexitime

Kimai plugin that provides a **flexitime MVP** on top of core Work Contract scaffolding:

- Running plus/minus balance on Employment contract → Working times
- Month lock / unlock (uses core `WorkingTimeService`)
- Printable month summary (PDF/print view)
- Immutable manual bookings (opening balances / corrections)
- Flexi leave (Time-Off) request + supervisor/admin approve

Annual leave and sickness are **out of scope** (keep in HR / Ci Anywhere).

## Install

```bash
# from punch-aariva root — copies ./plugins → ./var/plugins and runs installer
./install-plugins.sh
# or force re-run migrations:
./install-plugins.sh --force
```

Installer command: `kimai:bundle:aarivaflexitime:install`

## Permissions

| Permission | Purpose | Default roles |
|---|---|---|
| `aariva_flexitime` | View balance box / month PDF | USER+ |
| `aariva_flexitime_leave` | Request flexi leave | USER+ |
| `aariva_flexitime_leave_approve` | Approve/reject leave | TEAMLEAD+ |
| `aariva_flexitime_approve` | Lock months | TEAMLEAD+ |
| `aariva_flexitime_booking` | Create manual bookings | ADMIN+ |
| `aariva_flexitime_unlock` | Unlock months | ADMIN+ |

## Configure users

1. Profile → Contract → mode **Hours per day**, set Mon–Fri (e.g. 7:24 for 37h)
2. Set supervisor for leave approvals
3. Optionally add an opening-balance booking

## Not included (yet)

- Public holiday import
- Attendance-project calculation mode
- Vacation/sickness SoR
- Core-hours / overtime caps (policy add-ons)
