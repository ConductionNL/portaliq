# client-environment-status Specification

**Status**: in-progress
**Scope**: portaliq
**OpenSpec changes**:

- [widget-head-link](../../changes/archive/2026-12-26-widget-head-link/)
- [fact-from-second-source](../../changes/archive/2026-12-26-fact-from-second-source/)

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
- @e2e exclude covered by tests/widget-head-link.spec.mjs 'mijn-commonground places the three links of board commonground/PtStart', 'a link stands beside the heading, in the page language' and 'the usage, facts and apps widgets draw their heading through it and offer the link to the editor' (node --test, run by check:specs)

#### Scenario: A link that leaves the site

- **GIVEN** a widget whose `link.href` is `https://elders.example/x`
- **WHEN** the widget draws
- **THEN** it draws its plain heading and no link
- @e2e exclude covered by tests/widget-head-link.spec.mjs 'without a usable link the heading is the plain heading it was' (node --test, run by check:specs)

#### Scenario: The heading in English

- **GIVEN** the usage widget placed with `label` "Opslag en gebruikers" and `labels.en` "Storage and users"
- **WHEN** Sanne opens the overview in English
- **THEN** the heading reads "Storage and users"; in Dutch it keeps "Opslag en gebruikers"
- @e2e exclude covered by tests/widget-head-link.spec.mjs 'a heading in the page language replaces the plain label' (node)

### Requirement: A fact may be read from the newest row of a second collection

A fact of the facts widget MAY declare `from`, a second source with an `app`
and a `collection`. The portal SHALL read that fact from the newest of the
visitor's own rows of that collection, the row whose `field` holds the
greatest value, through the same subject-scoped read as the widget's own row,
and SHALL read each second source once per widget. While the second source is
unknown or cannot be read the fact SHALL draw nothing. A fact MAY declare
`chip`, a field of the same row, drawn after the value in the words of the
collection's `valueLabels` for that field (else the value itself) and in the
tone `chipTones` names for the value (else neutral). A fact MAY declare a
`prefix` (per language in `prefixes`) written before a non-empty value, and
`render` MAY be `month` or `shortDate`.

#### Scenario: The newest invoice beside the contract

- **GIVEN** a contract card whose fact "Laatste factuur" reads `invoiceDate` as a month from shillinq `salesInvoices`, with `chip: lifecycleState` and `chipTones: {paid: success}`
- **AND** the visitor's invoices of 1 October (overdue), 1 November (paid) and 1 December 2026 (paid)
- **WHEN** the card shows
- **THEN** it reads "Laatste factuur  december 2026" with the chip "Betaald" in the success tone
- @e2e exclude covered by tests/fact-from-second-source.spec.mjs 'the newest row is the one whose field is the latest' and 'the card reads the newest invoice with its chip beside the contract' (node --test, run by check:specs)

#### Scenario: The second source is unknown

- **GIVEN** the same card while the invoices cannot be read
- **WHEN** the card shows
- **THEN** the other facts show and "Laatste factuur" is left out
- @e2e exclude covered by tests/fact-from-second-source.spec.mjs 'while the second source is unknown its fact draws nothing' (node --test, run by check:specs)

#### Scenario: A signed agreement

- **GIVEN** a fact on `processingAgreementSignedOn` with `render: shortDate` and `prefix: getekend`
- **WHEN** the agreement was signed on 3 March 2026
- **THEN** it reads "getekend 3 mrt 2026"
- @e2e exclude covered by tests/fact-from-second-source.spec.mjs 'a month and a short day read as the board writes them' and 'the card reads the newest invoice with its chip beside the contract' (node --test, run by check:specs)
