# portal-page-period Specification

## Purpose
The portal detail page shows its traffic figures for one period, chosen once in the page band, so every figure on the page reads the same days.

## Requirements

### Requirement: The portal page's traffic figures follow one period selector

The portal detail page SHALL declare one page filter `period` with the options 7 days, 30 days and 12 months (values
`7`, `30`, `365`) and 30 days by default, drawn in the band above the four traffic figures. Each figure SHALL ask the
traffic summary for the days that filter holds (`content.days: "@workspace.period"`) and SHALL draw no period picker of its
own. A KPI card without `content.days` SHALL keep its own `dateRange` picker.

#### Scenario: choosing 7 days

- **GIVEN** a measured portal's page, opened on 30 days
- **WHEN** the reader chooses 7 days in the band
- **THEN** all four figures ask `/api/traffic/summary` with `days=7`
- @e2e exclude covered in part by tests/portal-page-period.spec.mjs 'every traffic figure reads the page period and has no picker of its own' and 'a card with days drops its picker and asks for those days' (node --test: the page declares the 7, 30 and 365 options and each card asks for `days` from the period). Not covered: a click on 7 days in a browser and the request it sends.
