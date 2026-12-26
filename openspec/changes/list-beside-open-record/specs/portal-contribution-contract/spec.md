## ADDED Requirements

### Requirement: A collection list may stay beside an open record

A `collection` entry of a portal's `blockLayout` MAY set `besideRecord: true`. The portal SHALL keep the option only as a boolean true and only on a `collection` entry. While a record is open on the page, the block SHALL stand in the side column; with no record open it SHALL stand where it stands without the option. A portal that does not set the option SHALL behave exactly as before.

#### Scenario: The list stays beside an open ticket
- **GIVEN** mijn-commonground's tickets page lays out the `clientRequests` list with `besideRecord: true`
- **WHEN** Sanne de Vries opens T-2026-0418 at 1440 px
- **THEN** the numbered ticket list stands in one column, with T-2026-0418 marked, and the conversation and details of T-2026-0418 in the other
- @e2e exclude covered by `node --test tests/block-layout.spec.mjs`; signed-in render check is a task of the story

#### Scenario: Nothing open, the list keeps the full width
- **GIVEN** the same page
- **WHEN** no ticket is open
- **THEN** the list is drawn in the main column as today
- @e2e exclude covered by `node --test tests/block-layout.spec.mjs`

#### Scenario: Phone width
- **GIVEN** the same page at 390 px
- **WHEN** a ticket is open
- **THEN** the ticket shows first and the list follows it, and nothing overflows the screen
- @e2e exclude covered by the stacked column order of the page grid; render check is a task of the story

#### Scenario: A portal without the option is unchanged
- **GIVEN** a portal whose collection block does not set the option
- **WHEN** a record is opened
- **THEN** the page behaves exactly as before
- @e2e exclude covered by `node --test tests/block-layout.spec.mjs` and `PortalBlockLayoutTest::testACollectionEntryMayStayBesideAnOpenRecord`
