# Proposal: availability-engine-template

## Why

The availability report and the portal overview are app code: `AvailabilityReport` (330 lines), `AvailabilityRollup` (256), `PortalOverview` (312) and their controllers. OpenRegister's report engine renders report templates, runs exports and schedules, and binds run-time parameters into filters. Keeping a second report path in portaliq means two places to fix, and no schedule or export for these figures.

## What changes

- The twelve-month availability report becomes the report template `availability` in portaliq's register configuration: a grouped section over `portalAvailabilityDaily` (available and total intervals per month, per portal) and a list section over `portalAvailabilityOutage`. The portal and the period come in as run-time parameters bound into the section filters.
- The portal overview reads the same engine render instead of `PortalOverview`.
- The screen and the routes read the engine render (json for the screen, csv, xlsx, ods, html and pdf for exports). Exports and schedules use the engine's.
- `AvailabilityReport`, `PortalOverview`, the report controller methods, their routes and tests are removed.

## Already true

The checks are already objects in the register schemas `portalAvailabilityDaily` and `portalAvailabilityOutage` (read through `AvailabilityStore`), so no data migration is needed and no secret is copied. The "data moves into a register" scenario is met by the existing schemas; this change names that instead of adding a repair step.

## Out of scope

The probe (`AvailabilityProbe`) and the rollup that writes the daily records stay: they write data, they do not report it.

## Points to settle in the parity test

- A month with no intervals reads as not measured (null), never 0 or 100. The template must keep that.
- Availability is `available / intervals` to two decimals; no maintenance window is subtracted.
- Moving to the engine limits the count to the caller's read rights; the old report did not.
