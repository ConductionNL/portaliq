## ADDED Requirements

### Requirement: A portal may show the signed-in company's facts on the overview (REQ-EXS-KVK-002)

A portal MAY declare `organisationCard`: a heading (`title`, `titles` per language), rows that each
name a label (`label`, `labels` per language) and an account claim (`fact`, such as
`organisationName` or `kvkNumber`), and a note under them (`note`, `notes` per language). The
content API SHALL serve the card well formed only (at most twelve rows; a row without a label or
with a claim name that is not a plain identifier is left out; a card without heading or rows is
none). The overview of the own area SHALL draw the card after its other content with the values
of the signed-in person's own account claims (`organisationName`, `organisationFacts`), in the page
language. A row whose claim has no value SHALL be left out, and a card without any value SHALL
NOT be drawn. The portal never holds a value.

#### Scenario: Fenna's overview shows her company
- **GIVEN** the portal `mijn-kvk` declares the card "Je organisatie" with Naam, KVK-nummer and Rechtsvorm
- **AND** Fenna's account claims `organisationName` "Bakkerij De Gouden Korst" and `kvkNumber` "90012345", and no legal form
- **WHEN** her overview opens
- **THEN** it shows "Je organisatie" with Naam "Bakkerij De Gouden Korst" and KVK-nummer "90012345", and no Rechtsvorm row

#### Scenario: A resident who signs in for no company
- **GIVEN** the same portal
- **WHEN** a person whose account names no company opens the overview
- **THEN** no card "Je organisatie" is drawn

#### Scenario: The English page
- **WHEN** Fenna reads the overview in English
- **THEN** the card reads "Your organisation" with "Name" and "KVK number"
