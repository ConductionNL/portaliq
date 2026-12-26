## ADDED Requirements

### Requirement: A row's sub line may name when the record last changed, relative to today

A place in a row's sub line (`subtitleTemplate`, `subtitleTemplates`) MAY name
a member of the record's envelope as `{@self.<member>}`. A place MAY end in
`:relative`: when its value is a day that is today or yesterday, the portal
SHALL write the page language's word for it ("vandaag", "gisteren"), and any
other day as the sub line writes a day. A part of the sub line whose place has
no day SHALL be left out, as for any empty place.

#### Scenario: A ticket that waits since yesterday

- **GIVEN** an open-tickets list whose sub line for `awaiting_customer` reads "{reference} · wacht op jouw akkoord sinds {@self.updated:relative}"
- **AND** ticket T-2026-0418 that waits on the client and last changed yesterday
- **WHEN** the list shows it on a Dutch page
- **THEN** its sub line reads "T-2026-0418 · wacht op jouw akkoord sinds gisteren"

#### Scenario: An older change

- **GIVEN** the same ticket last changed on 10 December of this year
- **WHEN** the list shows it
- **THEN** its sub line reads "T-2026-0418 · wacht op jouw akkoord sinds 10 december"
