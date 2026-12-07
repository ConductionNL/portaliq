## ADDED Requirements

### Requirement: A side-column note may stand on the tint
A portal's `blockNotes` entry MAY set `tone: 'tint'`. On a record page drawn as cards, the site SHALL then draw that
side-column note as a card on the set's aside tint with its border in the same colour, its sentence and link as the
set's tint note type. A note without `tone`, or with `plain`, SHALL draw as before; any other value SHALL be dropped.

#### Scenario: Fenna reads what other organisations do now
- GIVEN mijn-kvk's note "Wat andere organisaties nu doen" with `tone: 'tint'` in the side column of Mijn zaken
- WHEN Fenna opens HR-2026-0412
- THEN the side column ends with that note on the light accent tint, its border the same colour
- AND it reads "KVK geeft je inschrijving door aan de Belastingdienst." with the link "Wat je verder regelt als starter"

#### Scenario: Another portal is unchanged
- GIVEN zuiddrecht's portal, whose notes set no `tone`
- THEN its notes draw as before
