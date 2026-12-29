## MODIFIED Requirements

### Requirement: The availability report and portal overview are a report template on OpenRegister's engine

The availability report and the portal overview SHALL be the report template `availability`, shipped in portaliq's register configuration and rendered by OpenRegister's report engine. The app SHALL carry no report code of its own for them.

#### Scenario: The template gives the same figures
- GIVEN a fixture of objects and the figures the current availability report and portal overview code produces for it
- WHEN the template `availability` renders through the engine for the same period and filters
- THEN every figure equals the old output, or this change names each deliberate difference

#### Scenario: The screen and the route read the engine
- GIVEN the availability report and portal overview in portaliq
- WHEN a user opens it or a caller asks for its figures or an export
- THEN the figures come from the engine (json output, or the engine's csv, xlsx, ods, html and pdf writers), exports and schedules use the engine's, and the user's read rights limit what is counted

#### Scenario: The data moves into a register
- GIVEN availability checks stored in portaliq's register schemas `portalAvailabilityDaily` and `portalAvailabilityOutage`
- WHEN the template renders
- THEN it reads those objects, and the app writes new records only into the register

#### Scenario: The app's own report code is gone
- GIVEN portaliq main after this change
- WHEN the tree is searched for `AvailabilityReport` and `PortalOverview`
- THEN they no longer exist, their routes are removed or answer from the engine render, and gate-119's count for the app is not higher

#### Deliberate differences in this change
This change moves the monthly figures onto the engine and leaves the rest for a follow-up story. The differences are named here on purpose:
- The CSV export and the outage list still read the stored report and the stored outages; the engine's export writers are not used yet.
- `AvailabilityReport` and `PortalOverview` remain as a thin layer over the engine render, and their routes stay; scenarios "The screen and the route read the engine" (exports) and "The app's own report code is gone" are finished by the follow-up story.
- The template has no outage-minutes section: nothing read it, and the summary sums the stored outages.
