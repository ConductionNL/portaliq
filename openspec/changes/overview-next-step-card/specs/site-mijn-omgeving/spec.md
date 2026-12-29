## ADDED Requirements

### Requirement: A collection block on the overview may draw its first row as a next-step card

A declared overview `collection` block MAY take `display: "nextStep"`. It MUST then draw only its
first row that holds its `where`, as one card: the block's `label` as eyebrow, the row's title and
sub line filled from the block's `rows` (`titleTemplate`, `subtitleTemplate`), and, when the block
words `more` (per language in `mores`), a link that opens the row as the block's other displays
open a row. Without such a row the card MUST say the block's `empty` sentence in the page language.

#### Scenario: The planned upgrade is the next step
@e2e exclude drawn from a seeded stackiq collection on a signed-in client portal; covered by the node test tests/overview-next-step-card.spec.mjs and PHPUnit PortalOverviewTest
- **GIVEN** Mijn Conduction declares "Volgende stap" over stackiq's `clientMaintenance`, planned rows only, with `display: "nextStep"` and `more` "Bekijk het plan"
- **WHEN** Fatima opens `/mijn` while an upgrade to Nextcloud 32 is planned
- **THEN** the side column shows one card with the eyebrow "Volgende stap", the title "Upgrade naar Nextcloud 32" and its sentence
- **AND** "Bekijk het plan" opens that maintenance row

#### Scenario: Nothing is planned
@e2e exclude an empty state of a seeded collection; covered by the node test tests/overview-next-step-card.spec.mjs
- **GIVEN** no maintenance is planned
- **WHEN** Fatima opens `/mijn`
- **THEN** the card says "Er staat geen onderhoud gepland. Zodra er iets aankomt, zie je het hier."
