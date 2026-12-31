## ADDED Requirements

### Requirement: The own-record list heading follows the page language

The heading of an own-record list SHALL be its `labels` entry for the page language, and its `label` when that language has none.

#### Scenario: English page
- **GIVEN** a block with label "Te tekenen" and labels `{en: "To sign"}`
- **WHEN** the page is shown in English
- **THEN** the heading reads "To sign"

#### Scenario: Dutch page or no translation
- **GIVEN** the same block
- **WHEN** the page is shown in Dutch, or the block has no English heading
- **THEN** the heading reads "Te tekenen"
