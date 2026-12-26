## ADDED Requirements

### Requirement: The traffic report MUST be a template on OpenRegister's report engine

Portaliq ships its traffic report as the report template `traffic`, a seed object of OpenRegister's `report-templates` schema, over the portal's daily roll-ups for a `portal` given at run time. Its figures, exports and schedules are the engine's; portaliq keeps no report calculation of its own.

#### Scenario: The template gives the same figures
- GIVEN a fixture of daily roll-ups and the figures the current traffic report code produces for it
- WHEN the template `traffic` renders through the engine for the same portal and period
- THEN every figure equals the old output, or this change's design names each deliberate difference

#### Scenario: The screen and the route read the engine
- GIVEN the traffic report in portaliq
- WHEN a user opens it or a caller asks for its figures or an export
- THEN the figures come from the engine (json output, or the engine's csv, xlsx, ods, html and pdf writers), exports and schedules use the engine's, and the user's read rights limit what is counted

#### Scenario: The app's own report code is gone
- GIVEN portaliq main after this change
- WHEN the tree is searched for `TrafficReportService`, `Service/Traffic/TrafficReport*` and `TrafficPageReport`
- THEN they no longer exist, their routes are removed or answer from the engine render, and gate-119's count for the app is not higher
