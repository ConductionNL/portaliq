# portal-contribution-contract: a sentence under My details

## ADDED Requirements

### Requirement: A portal may word a sentence under My details

A portal MAY declare `detailsIntro`, a sentence of at most 300 characters, and `detailsIntros`, that
sentence per language code. My details MUST show it under its heading in the page's language,
falling back to `detailsIntro`; without one it MUST show no line.

#### Scenario: board zuidwaard/PtAccount
- **GIVEN** Mijn Zuidwaard declares "Zo kennen wij je. Klopt er iets niet? Pas het hier aan, dan gebruiken we het meteen voor je afspraken, facturen en berichten."
- **WHEN** Wilma opens Mijn gegevens in Dutch
- **THEN** that sentence stands under the heading "Mijn gegevens"
- @e2e exclude pinned by `tests/registered-details.spec.mjs` and `PortalShellTest::testTheDetailsIntroIsTextPerLanguage`; live check in the change's tasks
