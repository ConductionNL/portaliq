## ADDED Requirements

### Requirement: A tasks block without a label continues the block above it

A `tasks` block MAY leave out `label`. The site MUST then show its rows without a heading of their own, so they read under the heading of the block above it, and MUST show nothing at all when the block has no rows: no heading, no empty state. While its rows load, and when they could not be read, it MUST still say so.

#### Scenario: The conversations and the permission slips under one heading
@e2e exclude Render checks in node: tests/mijn-components.spec.mjs; the rendered overview by learniq tests/e2e/portal-design/wilgenboom.spec.ts
- GIVEN a guardian overview with a tasks block "Wat u nog moet doen" over the conversations and, after it, a tasks block without a label over the permission slips
- WHEN the page renders with one open conversation and one open permission slip
- THEN "Wat u nog moet doen" stands once, with both tasks under it

#### Scenario: No permission slip to answer
@e2e exclude Render check in node: tests/mijn-components.spec.mjs
- GIVEN the same overview with no open permission slip
- WHEN the page renders
- THEN the second block shows nothing, and no second "U hoeft nu niets te doen" stands under the first

### Requirement: The phone menu's count badge stays readable on every theme

The count badge on the phone's menu toggle MUST read the theme's count-badge colours, the same ones the menu's own badges read, and fall back to the accent only when the theme names none.

#### Scenario: De Wilgenboom on a phone
@e2e exclude CSS check in node: tests/site-look/toggle-badge-contrast.spec.mjs; axe on the phone in learniq tests/e2e/portal-design/wilgenboom.spec.ts
- GIVEN De Wilgenboom's theme with a yellow accent and Fatima with two new items
- WHEN she opens Mijn Wilgenboom on a phone
- THEN the toggle reads "2 nieuw" with no serious contrast finding
