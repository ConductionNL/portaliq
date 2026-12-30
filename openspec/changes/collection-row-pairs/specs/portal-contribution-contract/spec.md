## ADDED Requirements

### Requirement: A portal may draw a collection row as label and value pairs

A portal's `blockLayout` entry MAY give a `collection` block the display `pairs`. The portal MUST then draw each row as the table's own columns, label over value, in column order, using the same words the table cell would show. A column that only opens the row and a column whose cell is empty MUST be left out. A block without the display MUST draw as before.

#### Scenario: The environment's facts as pairs
@e2e exclude covered by tests/collection-row-pairs.spec.mjs; the page render at 1440 and 390 is portaliq#5242's own check
- GIVEN Mijn Conduction lays out stackiq's `clientEnvironments` table with `display: pairs`
- AND the signed-in client has one environment at zuiddrecht.cloud.conduction.nl on package Plus with Nextcloud 31.0.4, 212 users, active
- WHEN the environment page is opened
- THEN it reads "Adres zuiddrecht.cloud.conduction.nl", "Pakket Plus", "Nextcloud 31.0.4", "Gebruikers 212" and "Status Actief" as label and value pairs, not as a table

#### Scenario: An empty cell is left out
@e2e exclude covered by tests/collection-row-pairs.spec.mjs
- GIVEN a row whose package is empty
- WHEN it is drawn as pairs
- THEN no "Pakket" pair is drawn
