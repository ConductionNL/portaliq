## ADDED Requirements

### Requirement: A dated row may carry a line above its title

A collection block with `display: rows` MAY declare `overlineDateField` and `overlineFields`. The site MUST then draw a muted line above the row's title: the date as a day in words, followed by the text of each named field, joined by " · ". An empty part MUST be left out, and an empty line MUST not be drawn. The server MUST keep only fields the collection projects, a lookup's name counting as projected.

#### Scenario: Homework due today
- **GIVEN** a rows block with `overlineDateField: dueAt` and `overlineFields: [courseName]`
- **AND** a row due today for Nederlands
- **WHEN** the page renders in Dutch
- **THEN** the line above its title reads "Vandaag · Nederlands", the day reading "Vandaag" because it is today
- @e2e exclude render helper, covered by node tests/site-school-displays.spec.mjs; the rendered overview by learniq tests/e2e/portal-design/vaartveld.spec.ts

#### Scenario: Homework due on another day
- **GIVEN** the same block and a row due on Friday 2 October of this year for Economie
- **WHEN** the page renders in Dutch, then in English
- **THEN** the line reads "Vrijdag 2 okt · Economie", then "Friday 2 Oct · Economie", with the year added only when it is not this year's
- @e2e exclude render helper, covered by node tests/site-school-displays.spec.mjs

### Requirement: A rows block may name the words of its status

A collection block with `display: rows` or `cards` MAY declare `statusLabels`, a map from a stored status value to its words. The pill MUST read the block's words for the row's value when there are any, else the collection's value label, else the value as stored. `statusTones` MUST stay keyed on the stored value. The server MUST keep at most 20 entries, each a non-empty text of at most 80 characters.

#### Scenario: A looked-up hand-in status
- **GIVEN** a rows block whose `statusField` is a lookup's name, with `statusLabels` `{submitted: "Ingeleverd"}` and `statusTones` `{submitted: "success"}`
- **WHEN** a row's looked-up value is `submitted`
- **THEN** its pill reads "Ingeleverd" in the success tone
- @e2e exclude render helper, covered by node tests/site-school-displays.spec.mjs and PHPUnit DisplayKeysTest
