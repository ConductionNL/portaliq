# Traffic reports as an engine template

## Why
Portaliq computes, exports and schedules its traffic reports with its own code (`TrafficReportService`, `Service/Traffic/TrafficReport*`, `TrafficPageReport`, about 2,500 lines). OpenRegister's report engine does all three for any register. One engine means one place to fix a figure, one set of export formats, one scheduler and one rights check (epic ConductionNL/.github#1208).

## What changes
- Portaliq ships a report template `traffic` as a seed object of OpenRegister's `report-templates` schema in `lib/Settings/portaliq_register.json`. It reads the portal's daily roll-ups (`portalTrafficDaily`) for a `portal` given at run time.
- The template gives the period's totals the old code folds: days, page views, sessions, visitors, engaged sessions, the bounce rate and the conversion rate, plus page views per day.
- Later slices point the Traffic page, the export route and the scheduled mail at the engine, and remove the old classes, their routes and their tests.

## What waits on the engine
The ranked lists (top pages, sources, not found, errors) and the outcome lists (goals, funnels, forms) are lists of objects inside each daily record. The engine groups on a property and on the values of an array property, but cannot yet sum a count field across the objects of an array grouped by one of their fields, and cannot keep only the top N rows (openregister#17182). Those sections are added once the engine can.

## Impact
- Register version 0.261.0 to 0.262.0.
- No change for users yet: the page, the route and the mail keep their current code until the parity test passes.

Tracking: ConductionNL/portaliq#5214
