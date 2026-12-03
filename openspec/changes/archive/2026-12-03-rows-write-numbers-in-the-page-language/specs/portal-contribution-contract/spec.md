## ADDED Requirements

### Requirement: A dated row writes a number in the page's language

A collection block with `display: rows` MUST write a number in a row's status and sub line the way the page's language writes numbers: a decimal comma on a Dutch page, a decimal point on an English one. A value label declared for the field MUST still win over the number, text MUST stay as it is, and without a page language the number MUST stay as stored.

#### Scenario: A grade on a Dutch page
- **GIVEN** a rows block with `statusField: value` over grades
- **AND** a grade row with value 6.9
- **WHEN** the page renders in Dutch
- **THEN** the row's status reads "6,9"
- @e2e exclude render helper, covered by node tests/site-school-displays.spec.mjs; the rendered overview by learniq tests/e2e/portal-design/vaartveld.spec.ts

#### Scenario: The same grade on an English page
- **GIVEN** the same row
- **WHEN** the page renders in English
- **THEN** the row's status reads "6.9"
- @e2e exclude render helper, covered by node tests/site-school-displays.spec.mjs
