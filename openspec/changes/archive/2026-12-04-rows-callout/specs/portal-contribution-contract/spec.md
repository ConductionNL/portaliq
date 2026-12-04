## ADDED Requirements

### Requirement: A dated row may hand a callout to the foot of its block

A `display: rows` block MAY declare `calloutField`, a field the collection projects. A row whose
field holds a text SHALL hand that text, in the page language, to the foot of the block, where it
stands as a callout with a decorative info mark (role `note`), after the rows and in their order.
The row itself SHALL NOT repeat it. A row without such a text adds no callout. A field the
collection does not project SHALL be dropped from the block.

#### Scenario: When the subsidy is paid out
- **GIVEN** planninq's "Geld en subsidie" rows block with `calloutField: callout`, and Wilma Brands' subsidy line whose `callout` reads "De subsidie wordt op jouw rekening gestort, meestal binnen acht weken na de aanvraag. ..."
- **WHEN** she opens Mijn project
- **THEN** that text stands as a callout under the money lines, not under the subsidy line
- @e2e exclude Unit tests in node: tests/site-school-displays.spec.mjs; PHPUnit DisplayKeysTest; the card verified live on Mijn Zuidwaard (board zuidwaard/PtProject)
