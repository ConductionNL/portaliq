

### Requirement: My details may show the record the account is linked to

When the signed-in account carries no registration identifier but its claims link it to a register
object (`objectRegister`, `objectSchema`, `objectId`), the registered-details answer SHALL be that
object's data with `kind: record`, read from the account and never from the request. A portal that
sets `detailsRecord` SHALL draw it with that layout: the line above the title, the title, the
sentence, the organisation button, the buttons, and the main and side sections, each text filled
from the record's paths. A row, list item or section whose placeholders are all empty MUST be left
out. A portal without `detailsRecord`, and an account with a BSN or KvK number, MUST see My details
as before.

The record's data SHALL carry `_updated`, the moment it last changed: the entity's own updated moment, else the
`updated` (then `created`) moment of its `@self` metadata, given as a date or a parsable text. Without any, the
record MUST carry no `_updated` and the line above the title is left out. A card made only of notes SHALL draw a
rule under its heading, as between its notes.

#### Scenario: Fenna opens Mijn gegevens
- **WHEN** Fenna's account is linked to Bakkerij De Gouden Korst's company record and the kvk site sets `detailsRecord`
- **THEN** the title reads "Bakkerij De Gouden Korst", the cards Onderneming, Vestiging, Activiteiten and Eigenaar en bevoegdheid fill the main column and Contactgegevens, Andere registers, Wat je hier niet wijzigt and Wie gebruikt deze gegevens the side column, and the line above the title says when the record last changed

#### Scenario: A field the record does not hold
- **WHEN** the record has no website
- **THEN** the Contactgegevens card leaves the Website row out

#### Scenario: An account with a KvK number
- **WHEN** an eHerkenning account with a KvK number opens My details
- **THEN** it sees the KvK record as before

#### Scenario: A record from a magic table
- **WHEN** the linked record's entity has no updated moment but its `@self` says `updated: 2026-12-06T09:14:00+00:00`
- **THEN** the line above the title reads "Handelsregister · bijgewerkt vandaag, 09.14 uur" on that day

#### Scenario: A card of notes
- **WHEN** the side column shows "Andere registers" with three notes
- **THEN** a rule runs under the heading and between the notes, 12px above and below each

#### Scenario: The set gives badges and the organisation button their own ink
- **WHEN** the set defines `--nldesign-website-account-task-badge-success-background`/`-color` and
  `--nldesign-website-account-greeting-organisation-color`
- **THEN** a done badge ("Nevenactiviteit") takes that background and ink, and the organisation button under the title
  takes that ink; a set without them keeps today's success tint and inherited ink

#### Scenario: A notice on a card takes the set's warning ground
- **WHEN** the kvk set names the waiting badge's ground (`--nldesign-website-account-task-badge-warning-background`, #fff3e0) and no `--nldesign-website-record-notice-background`
- **THEN** the Vestiging card's pending-change notice is drawn on #fff3e0, as board kvk/PtCompany; a set without either keeps the mixed warning tint
