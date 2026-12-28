# portal-traffic-kpi-cards Specification

## Purpose

The headline traffic numbers of a portal and of the Traffic page read as four KPI cards fed by one summary endpoint. This spec fixes which four numbers, where they appear and how the endpoint answers them for a period.

## Requirements

### Requirement: The portal page MUST open with four traffic KPI cards

The portal detail page SHALL show page views, sessions, visitors and engaged sessions as four KPI cards above the portal details. Each card SHALL carry its own period picker, default the last 30 days, and SHALL link to the Traffic page with the portal selected. A portal whose `traffic.enabled` is not true SHALL read "Not measured" on every card and SHALL NOT request its figures.

#### Scenario: A measured portal shows its last 30 days

- GIVEN a portal with `traffic.enabled: true` and daily records for the last 30 days
- WHEN an admin opens the portal's detail page
- THEN four KPI cards show the page views, sessions, visitors and engaged sessions of those 30 days
- AND the figures equal the Traffic page's for the same portal and period
- @e2e exclude covered by tests/portal-traffic-kpi-card.spec.mjs 'a measured portal asks the summary for its own figures over the page period' (node), tests/portal-page-period.spec.mjs 'the portal page declares one period filter, 30 days by default' (node), tests/Unit/Controller/TrafficReportControllerTest.php::testTheSummaryFoldsTheLastThirtyDaysByDefault (phpunit) and tests/e2e/traffic-kpi-cards.spec.ts 'a measured portal opens with its four cards, and they follow the page period' (playwright)

#### Scenario: A card's period picker changes only that card

- GIVEN the portal detail page with its four cards
- WHEN the admin picks "Last 7 days" on the page views card
- THEN that card shows the page views of the last 7 days
- AND the other three cards keep their own period
- @e2e exclude drift: portal-page-period replaced the per-card pickers with one period for the whole page, so no card has a picker to change. tests/portal-page-period.spec.mjs 'every traffic figure reads the page period and has no picker of its own' (node) and tests/e2e/traffic-kpi-cards.spec.ts 'a measured portal opens with its four cards, and they follow the page period' (playwright) assert that instead. This scenario should be rewritten to the page period

#### Scenario: An unmeasured portal says so

- GIVEN a portal with measurement off
- WHEN an admin opens its detail page
- THEN every card reads "Not measured"
- AND no summary request is made
- @e2e exclude covered by tests/portal-traffic-kpi-card.spec.mjs 'an unmeasured portal reads "Not measured" and gets no endpoint to ask' (node) and tests/e2e/traffic-kpi-cards.spec.ts 'an unmeasured portal says so and asks for nothing' (playwright)

#### Scenario: A card opens the Traffic page on this portal

- GIVEN the portal detail page of portal `open-tilburg`
- WHEN the admin clicks a card
- THEN the Traffic page opens with `open-tilburg` selected
- @e2e exclude covered by tests/portal-traffic-kpi-card.spec.mjs 'every card opens the Traffic page with its own portal selected' (node) and tests/e2e/traffic-kpi-cards.spec.ts 'a card opens the Traffic page on its portal, where the numbers are cards too' (playwright)

### Requirement: The Traffic page MUST show its four headline numbers as KPI cards

The Traffic page SHALL show page views, sessions, visitors and engaged sessions as four KPI cards below the overview card. The cards SHALL follow the portal, period and segment chosen on the overview, and SHALL read "Not measured" for a portal that is not measured and "No traffic recorded yet" for a measured portal without records, never a zero. The Traffic page SHALL select the portal named in its `portal` query parameter when that portal exists.

#### Scenario: The cards follow the overview's selectors

- GIVEN the Traffic page with a measured portal selected
- WHEN the reader picks another period or segment on the overview
- THEN all four cards show the figures of that period and segment
- @e2e exclude covered in part by tests/e2e/traffic-kpi-cards.spec.ts 'a card opens the Traffic page on its portal, where the numbers are cards too' (playwright: the cards follow a change of period) and tests/traffic-kpi-loading.spec.mjs 'the count itself is unchanged: the metric total, or 0 under an empty state' (node: a card draws the total of the report the overview selects). No test changes the segment

#### Scenario: The query parameter selects the portal

- GIVEN portals `open-tilburg` and `open-breda`, both measured
- WHEN the reader opens `/traffic?portal=open-breda`
- THEN `open-breda` is selected
- @e2e exclude covered by tests/portal-traffic-kpi-card.spec.mjs 'the Traffic page selects the portal named in ?portal=, and keeps its own otherwise' (node) and tests/e2e/traffic-kpi-cards.spec.ts 'a card opens the Traffic page on its portal, where the numbers are cards too' (playwright)

### Requirement: The summary endpoint MUST return a portal's four totals for a period

`GET /api/traffic/summary` SHALL take a portal slug and a period of 7, 30, 90 or 365 days, empty meaning 30, ending today in UTC. It SHALL fold the portal's "all visits" daily records with the same arithmetic as the scheduled report, and SHALL answer 400 with a reason for a malformed slug or an unknown period. It SHALL stay admin-only.

#### Scenario: The totals exclude segment rows

- GIVEN a portal day with an "all visits" record of 10 page views and a segment record of 4
- WHEN the summary is requested for that portal
- THEN `pageViews` is 10
- @e2e exclude covered by tests/Unit/Controller/TrafficReportControllerTest.php::testTheSummaryFoldsTheLastThirtyDaysByDefault (phpunit: the summary asks only for the "all visits" records, segment empty) and tests/e2e/traffic-kpi-cards.spec.ts 'the summary endpoint folds the all-visits records and refuses a bad period' (playwright)

#### Scenario: A bad period is refused

- WHEN the summary is requested with `days=12`
- THEN the response is 400 with `invalid-period`
- @e2e exclude covered by tests/Unit/Controller/TrafficReportControllerTest.php::testABadSummaryRequestIsRefusedWithAReason (phpunit) and tests/e2e/traffic-kpi-cards.spec.ts 'the summary endpoint folds the all-visits records and refuses a bad period' (playwright)

### Requirement: The Traffic page MUST show what was measured, and say when it was not

The Traffic page SHALL show a measured portal's figures, and SHALL say so when a portal is not measured or has no figures yet, in two different states. Neither state SHALL render a chart. Where the page used to list the top transitions, it SHALL show the path explorer of portal-traffic-path-explorer.

#### Scenario: Measurement is disabled for a portal

- **WHEN** a portal has no measurement enabled
- **THEN** the Traffic page says so for that portal
- **AND** it does NOT render an empty chart
- @e2e exclude covered in part by tests/portal-traffic-kpi-card.spec.mjs 'the Traffic page says "not measured" and "no traffic recorded yet" apart, and draws the numbers otherwise' (node: an unmeasured or missing portal is the not-measured state). No test asserts that the chart is left out

#### Scenario: A measured portal without figures is not the same as an unmeasured one

- **WHEN** a portal measures traffic but the aggregation job has written no daily record for the range
- **THEN** the Traffic page says no traffic was recorded yet, in different words and a different element than "not measured"
- **AND** neither state renders a chart
- @e2e exclude covered in part by tests/portal-traffic-kpi-card.spec.mjs 'the Traffic page says "not measured" and "no traffic recorded yet" apart, and draws the numbers otherwise' (node: a measured portal without records is the no-data state, drawn in its own traffic-empty element, not traffic-not-measured). No test asserts that the chart is left out

#### Scenario: The page shows the numbers for a measured portal

- **WHEN** a portal measures traffic and a daily record exists for the range
- **THEN** the Traffic page shows page views, sessions, visitors and engaged sessions for the last 30 days, a chart per day, the top pages with entrances and exits, the path explorer, and the sources by channel
- **AND** switching the portal selector to another portal switches every widget on the page
- @e2e exclude covered in part by tests/portal-traffic-kpi-card.spec.mjs 'the Traffic page says "not measured" and "no traffic recorded yet" apart, and draws the numbers otherwise' (node: a measured portal with records shows no empty state) and tests/traffic-summary.spec.mjs 'sums the totals over the range only', 'merges pages across days and ranks them' and 'groups referrers by channel with the busiest hosts' (node). No test switches the portal and checks every widget
