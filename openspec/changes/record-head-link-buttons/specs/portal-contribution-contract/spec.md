## ADDED Requirements

### Requirement: A record head button may open an address filled from the record

A record head button MAY carry `href` in place of `action`. The address
SHALL be a path in the site or an https address. Its `{field}` names SHALL
be filled from the open record, each value URL-encoded. A button whose named
field is empty, or whose filled address is no site path or https address,
SHALL NOT be drawn. The button SHALL be drawn as a link with the head's
button style; an https address SHALL open in a new tab without an opener.

#### Scenario: Board commonground/PtEnvironment

- **GIVEN** mijn-commonground's head over stackiq `clientEnvironments` with the buttons `https://{testHost}` (secondary) and `https://{host}`
- **WHEN** Sanne opens the environment noorderwaard.commonground.nu with test host test.noorderwaard.commonground.nu
- **THEN** the head shows "Open de testomgeving" outlined and "Open de werkplek" primary, opening https://test.noorderwaard.commonground.nu and https://noorderwaard.commonground.nu

#### Scenario: An empty field or an unsafe address

- **GIVEN** a head button with `href` `https://{testHost}`, or one with `javascript:` or `//other.example`
- **WHEN** the record has no test host, or the address is not a site path or https address
- **THEN** that button is not drawn and the site keeps it out of the stored portal

### Requirement: A record head may carry an eyebrow over the title

A record head MAY carry `eyebrow`, a fixed line in the page language
(`translations` per language). The page SHALL draw it over the record's
title in the style of the own-area page eyebrow, and SHALL then draw the
badge and meta line under the title instead of over it. A head without an
eyebrow SHALL draw as before.

#### Scenario: Board commonground/PtEnvironment

- **GIVEN** mijn-commonground's head over stackiq `clientEnvironments` with eyebrow "Omgeving en apps"
- **WHEN** Sanne opens the environment noorderwaard.commonground.nu
- **THEN** the head reads "Omgeving en apps", then the host as the h1, then "Nextcloud 33.0.1 · …" under it
