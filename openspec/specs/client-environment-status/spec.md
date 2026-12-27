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
