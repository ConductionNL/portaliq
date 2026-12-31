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

### Requirement: A pairs block may pick its own facts

A `collection` block drawn as `pairs` MAY name its own `columns`, as a block drawn as a table may: a field name picks the collection's column, and an object `{field, label, labels, render}` heads a fact itself in the page language. The portal MUST then draw exactly those facts, in that order, with the block's own words per value. A column MAY render a date as `longDate`, with its month written out in the page language (14 maart 2024, March 14, 2024). A pairs block without `columns` MUST draw the table's own columns, as before.

#### Scenario: The environment's facts as the board draws them
@e2e exclude covered by tests/collection-row-pairs.spec.mjs; the page render at 1440 and 390 is portaliq#5242's own check
- GIVEN Mijn Conduction lays out stackiq's `clientEnvironments` as pairs with the columns Nextcloud, Host, Pakket and Klant sinds (board conduction/PtEnvironment)
- AND the signed-in client's environment runs Nextcloud 31.0.4, is hosted by Procolix, is on Common Ground+ and became a client on 1 April 2024
- WHEN the environment page is opened in Dutch
- THEN it reads "Nextcloud 31.0.4", "Host Procolix", "Pakket Common Ground+" and "Klant sinds 1 april 2024", in that order, with the month written out
- AND in English the headings read "Nextcloud", "Host", "Package" and "Customer since"

#### Scenario: A pairs block without its own columns
@e2e exclude covered by tests/collection-row-pairs.spec.mjs
- GIVEN a pairs block that names no columns and no words per value
- WHEN it is drawn
- THEN it draws the collection's columns as the app declares them
