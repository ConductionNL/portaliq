# client-environment-status Specification

## Purpose

The Mijn omgeving widgets show a client the state of its own environment. This spec holds the widget requirements that arrived through archived changes.

## Requirements

### Requirement: A Mijn omgeving widget may draw a link beside its heading

The usage (`nlOwnUsage`), facts (`nlOwnFacts`) and apps (`nlOwnApps`) widgets
MAY take `link: {label, labels?, href}`. When the label is not empty and the
href is a path in the site, the widget SHALL draw the link beside its heading,
its words read in the page language (`labels[language]` before `label`).
Otherwise the widget SHALL draw its plain heading and no link. A plain click
SHALL follow the link inside the site. The heading itself MAY likewise take
`labels`, read in the page language before `label`.

#### Scenario: Board commonground/PtStart

- **GIVEN** mijn-commonground's overview with the usage, apps and contract widgets
- **WHEN** Sanne opens the overview in Dutch
- **THEN** "Uitbreiden" stands beside "Opslag en gebruikers", "Beheren" beside "Apps" and "Bekijken" beside "Contract en facturen"

#### Scenario: A link that leaves the site

- **GIVEN** a widget whose `link.href` is `https://elders.example/x`
- **WHEN** the widget draws
- **THEN** it draws its plain heading and no link

#### Scenario: The heading in English

- **GIVEN** the usage widget placed with `label` "Opslag en gebruikers" and `labels.en` "Storage and users"
- **WHEN** Sanne opens the overview in English
- **THEN** the heading reads "Storage and users"; in Dutch it keeps "Opslag en gebruikers"

### Requirement: A usage line may carry a note under its bar

The usage widget (`nlOwnUsage`) MAY take `notes`, keyed by line (`storage`,
`users`), each `{note, notes?, warning?, warnings?, warns?}`. A line with a
note SHALL draw it under its bar, read in the page language (`notes[language]`
before `note`), with `{used}`, `{contracted}`, `{left}` and `{percent}` filled
from the line's own figures. While the line is in the warning tone and a
warning text is given, the line SHALL draw the warning text instead and SHALL
NOT draw the "Almost full" chip. A note that names a figure the line does not
have SHALL NOT be drawn. A line whose notes say `warns: false` SHALL NOT take
the warning tone.

#### Scenario: Board commonground/PtStart
@e2e exclude rendered signed in on a local stack; the node spec covers the lines
- GIVEN 1,84 TB of 2 TB storage and 412 of 420 licences in use
- WHEN Sanne opens the overview in Dutch
- THEN storage shows 92% with "Bijna vol. Breid je opslag uit, of ruim oude versies op." under its bar and no chip
- AND users shows 98% with "8 licenties vrij. Het aantal mag elke maand anders zijn." under its bar, not in the warning tone

#### Scenario: No contract, no made-up number
@e2e exclude covered by tests/usage-line-notes.spec.mjs
- GIVEN an environment without a contracted figure
- WHEN the widget draws the users line with the note "{left} licenties vrij"
- THEN the line shows the number in use and no note
