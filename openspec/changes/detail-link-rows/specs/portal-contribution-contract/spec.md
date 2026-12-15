## ADDED Requirements

### Requirement: A detail field may read as link rows

A collection's field whose `fieldConfigs` format is `links` SHALL hold a list
of `{kind, title, detail}` and the detail card SHALL draw it as rows of the
title over the detail, at most five, leaving out a row without a title. A
detail block's `kindRoutes` SHALL map a kind to an in-site route; a row whose
kind has a route SHALL lead there, and any other row SHALL read as text. A
route out of the site SHALL NOT be kept.

#### Scenario: The ticket names its environment

- **GIVEN** a ticket whose `relations` hold `{kind: environment, title: "OpenCatalogi 2.4.0", detail: "zuiddrecht.conduction.cloud"}`
- **AND** the detail block routes `environment` to `/mijn/stackiq/clientEnvironments`
- **WHEN** the client opens the ticket
- **THEN** the card draws "OpenCatalogi 2.4.0" as a link to the environment page, with "zuiddrecht.conduction.cloud" under it

#### Scenario: A route out of the site

- **GIVEN** a detail block whose `kindRoutes` route `environment` to `https://example.org`
- **WHEN** the layout is read
- **THEN** that route is left out and the row reads as text
